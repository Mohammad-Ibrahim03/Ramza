<?php

namespace App\Services;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\PortfolioItem;
use App\Models\StripeCheckout;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AccountDeletion
{
    public function delete(User $account): array
    {
        try {
            return DB::transaction(function () use ($account) {
                $user = User::lockForUpdate()->findOrFail($account->id);
                if ($user->role === 'admin' || Application::where('applicant_email', $user->email)->exists()) {
                    throw ValidationException::withMessages(['deletion' => 'This account has retained records and needs a retention review.']);
                }
                if (StripeCheckout::where('user_id', $user->id)->whereNotNull('active_scope')->exists()) {
                    throw ValidationException::withMessages(['deletion' => 'This account has an open Stripe checkout. Close the checkout before deleting the account.']);
                }

                $files = [\App\Support\DisplayPreferences::path($user), 'account-avatars/'.$user->id, 'account-covers/'.$user->id, $user->freelancerProfile?->cv_url];
                $files = [...$files, ...PortfolioItem::withTrashed()->where('freelancer_id', $user->id)
                    ->where('cover_url', 'like', 'portfolio/blocks/%')->toBase()->pluck('cover_url')->all()];
                $blocks = \App\Models\PortfolioBlock::withTrashed()->whereIn('portfolio_item_id',
                    PortfolioItem::withTrashed()->where('freelancer_id',$user->id)->select('id'))->get();
                foreach ($blocks as $block) {
                    $files[] = $block->storage_path;
                    $files[] = $block->metadata['after'] ?? null;
                }
                $files = [...$files, ...PortfolioItem::withTrashed()->where('freelancer_id', $user->id)
                    ->where(fn ($q) => $q->whereNull('project_id')->orWhere('storage_path', 'like', 'portfolio/blocks/%'))->pluck('storage_path')->all()];

                AuditLog::where('actor_id', $user->id)->where('action', 'privacy.deletion_requested')->update(['actor_id' => null]);
                $user->tokens()->delete();
                $user->delete();
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                DB::table('analytics_events')->where('user_id', $user->id)->update(['user_id' => null]);
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table'))->where('user_id', $user->id)->delete();
                }

                return array_values(array_filter($files));
            });
        } catch (QueryException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1451) {
                throw $error;
            }

            throw ValidationException::withMessages(['deletion' => 'This account is linked to marketplace history and needs a retention review.']);
        }
    }

    public function removeFiles(array $files): void
    {
        Storage::disk('local')->delete($files);
    }
}
