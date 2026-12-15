<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\FreelancerProfile;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\MarketplaceEvents;
use App\Services\UploadScanner;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ApplicationController extends Controller
{
    public function create()
    {
        return view('marketplace.join');
    }

    public function store(Request $request, AiProvider $ai, UploadScanner $scanner, MarketplaceEvents $events)
    {
        \App\Http\Controllers\Auth\SignupCode::verify($request, 'applicant_email');
        $data = $request->validate([
            'applicant_email' => 'required|email|max:255', 'applicant_name' => 'required|string|max:255', 'kind' => 'required|in:student,graduate',
            'cv' => 'required_if:kind,student|nullable|file|mimes:pdf|max:10240', 'portfolio_url' => 'required_if:kind,student|nullable|url:http,https|max:2048',
            'degree' => 'required_if:kind,graduate|nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'certificates' => 'nullable|array|max:5', 'certificates.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);
        $email = mb_strtolower($data['applicant_email']);
        $lock = 'application:'.substr(hash('sha256', $email), 0, 48);
        abort_unless((int) DB::selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$lock])->acquired === 1, 503);
        $paths = [];
        try {
            $prior = Application::where('applicant_email', $email)->where('barred_until', '>', now())->latest('barred_until')->first();
            if ($prior || Application::where('applicant_email', $email)->where('status', 'pending')->exists() || User::where('email', $email)->exists()) {
                throw ValidationException::withMessages(['applicant_email' => 'Unable to complete this application. Check your details or contact support.']);
            }
            foreach (array_filter([$data['cv'] ?? null, $data['degree'] ?? null, ...($data['certificates'] ?? [])]) as $upload) {
                $scanner->check($upload);
            }
            $cv = isset($data['cv']) ? $data['cv']->store('applications', 'local') : null;
            if (isset($data['cv'])) {
                abort_unless($cv, 500);
                $paths[] = $cv;
            }
            $documents = [];
            if ($data['kind'] === 'graduate') {
                foreach ([$data['degree'], ...($data['certificates'] ?? [])] as $index => $upload) {
                    $path = $upload->store('applications', 'local');
                    abort_unless($path, 500);
                    $paths[] = $path;
                    $documents[] = ['type' => $index === 0 ? 'degree' : 'certificate', 'file_url' => $path,
                        'sha256' => hash_file('sha256', $upload->getRealPath())];
                }
            }
            $applicationData = [
                'applicant_name' => $data['applicant_name'], 'applicant_email' => $email, 'kind' => $data['kind'],
                'portfolio_url' => $data['portfolio_url'] ?? null, 'cv_url' => $cv, 'documents' => $documents,
                'ai_result' => $documents ? $ai->verifyDocuments($documents, $data['applicant_name']) : null,
                'submitted_at' => now(), 'due_at' => now()->addHours(48),
            ];
            [$application, $user] = DB::transaction(function () use ($applicationData, $events) {
                $application = Application::create($applicationData);
                if ($application->kind !== 'graduate') {
                    $events->notifySupport('application.pending', ['application_id'=>$application->id, 'title'=>'New application for review']);
                    return [$application, null];
                }

                return [$application, $this->approveAccount($application, null, $events)];
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?)', [$lock]);
        }

        \App\Http\Controllers\Auth\SignupCode::forget($request, $email);
        $response = redirect(URL::temporarySignedRoute('applications.show', now()->addDays(62), $application));

        return $user ? $this->sendPasswordSetup($user, 'Graduate account approved. ', $response) : $response;
    }

    public function show(Application $application)
    {
        return view('marketplace.application', compact('application'));
    }

    public function review(Application $application)
    {
        return view('marketplace.admin', ['section' => 'application-review', 'days' => 30, 'application' => $application]);
    }

    public function document(Application $application, string $index)
    {
        $path = $index === 'cv' ? $application->cv_url : ($application->documents[$index]['file_url'] ?? null);
        abort_unless($path, 404);

        return Storage::disk('local')->download($path);
    }

    public function decide(Request $request, Application $application, MarketplaceEvents $events)
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected', 'reason' => 'required_if:decision,rejected|nullable|string|max:2000']);
        $user = DB::transaction(function () use ($request, $application, $data, $events) {
            $application = Application::lockForUpdate()->findOrFail($application->id);
            abort_unless($application->status === 'pending', 409);
            if ($data['decision'] === 'approved') {
                return $this->approveAccount($application, $request->user()->id, $events);
            }
            $application->forceFill(['status' => 'rejected', 'reject_reason' => $data['reason'],
                'decided_by' => $request->user()->id, 'decided_at' => now()])->save();
            $events->record($request->user()->id, 'application.rejected', 'application', $application->id);

            return null;
        });
        if ($user) {
            return $this->sendPasswordSetup($user, 'Application approved. ');
        }

        return back()->with('status', 'Decision recorded.');
    }

    private function approveAccount(Application $application, ?string $admin, MarketplaceEvents $events): User
    {
        if (User::where('email', $application->applicant_email)->exists()) {
            throw ValidationException::withMessages(['applicant_email' => 'Unable to complete this application. Check your details or contact support.']);
        }

        $user = new User(['full_name' => $application->applicant_name, 'email' => $application->applicant_email,
            'password' => Str::random(64), 'country' => 'JO']);
        $user->role = 'freelancer';
        $user->save();
        $verified = $admin !== null && $application->kind === 'graduate';
        FreelancerProfile::create(['user_id' => $user->id, 'kind' => $application->kind, 'cv_url' => $application->cv_url,
            'is_verified' => $verified, 'verified_at' => $verified ? now() : null]);
        $application->forceFill(['status' => 'approved', 'reject_reason' => null,
            'decided_by' => $admin, 'decided_at' => now(), 'user_id' => $user->id])->save();
        $events->record($admin, 'application.approved', 'application', $application->id, ['automatic' => $admin === null]);

        return $user;
    }

    public function resendPasswordSetup(Application $application)
    {
        abort_unless($application->status === 'approved' && $application->user_id, 404);
        $user = User::whereKey($application->user_id)->where('role', 'freelancer')->where('is_active', true)->firstOrFail();

        return $this->sendPasswordSetup($user);
    }

    private function sendPasswordSetup(User $user, string $prefix = '', ?RedirectResponse $response = null)
    {
        $response ??= back();
        try {
            $status = Password::sendResetLink(['email' => $user->email, 'is_active' => true]);
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $error) {
            report($error);

            return $response->withErrors(['password_setup' => $prefix.'The password setup email could not be sent. You can retry after the mail connection is restored.']);
        }

        if ($status === Password::RESET_THROTTLED) {
            return $response->withErrors(['password_setup' => $prefix.'A setup link was recently requested. Wait one minute before trying again.']);
        }
        if ($status !== Password::RESET_LINK_SENT) {
            return $response->withErrors(['password_setup' => $prefix.'A setup link could not be created for this account.']);
        }

        $mailer = config('mail.default');
        $message = config("mail.mailers.{$mailer}.transport") === 'log'
            ? 'Password setup link written to the local mail log. Outbound email is not configured.'
            : 'Password setup email sent. The link expires in '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutes.';

        return $response->with('status', $prefix.$message);
    }
}
