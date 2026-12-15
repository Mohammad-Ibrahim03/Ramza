<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class PlanEditor
{
    public function hasSubscribers(Plan $plan): bool
    {
        return Subscription::where('plan_id', $plan->id)->where(fn ($q) => $q
            ->where('current_period_end', '>', now())->orWhere('status', 'past_due'))->exists();
    }

    public function save(Plan $plan, Request $request, array $base): void
    {
        $data = $request->validate([
            'edit_features' => 'sometimes|accepted',
            'headline' => 'nullable|string|max:150',
            'benefits' => 'nullable|string|max:900',
            'brief_daily' => 'nullable|integer|min:0|max:1000',
            'job_limit' => 'nullable|integer|min:0|max:10000',
            'cv_lab' => 'sometimes|boolean',
            'visibility_insights' => 'sometimes|boolean',
            'pulse_ai' => 'sometimes|boolean',
            'delivery_ai' => 'sometimes|boolean',
            'compare_applicants' => 'sometimes|boolean',
        ]);

        if ($plan->exists) {
            foreach (['code', 'audience'] as $field) {
                if ($plan->$field !== $base[$field]) {
                    throw ValidationException::withMessages([$field => 'Create a new plan for a different code or audience.']);
                }
            }
            if ((int) $plan->price_cents !== (int) $base['price_cents'] &&
                $this->hasSubscribers($plan)) {
                throw ValidationException::withMessages(['price_cents' => 'This plan has subscribers. Create a new plan to change pricing.']);
            }
        }
        $freelancer = $base['audience'] === 'freelancer';
        $base['gives_badge'] = $freelancer && $request->boolean('gives_badge');
        if (!$freelancer) {
            $base['boost_weight'] = 0;
        }
        if ($request->boolean('edit_features') || !$plan->exists) {
            $paid = (int) $base['price_cents'] > 0;
            $flags = $freelancer ? ['cv_lab','visibility_insights','pulse_ai'] : ['delivery_ai','compare_applicants'];
            $features = ['managed' => true, 'headline' => $data['headline'] ?? ''];
            foreach ($flags as $key) {
                $features[$key] = $request->boolean($key);
            }
            $limit = $freelancer ? 'brief_daily' : 'job_limit';
            $features[$limit] = (int) ($data[$limit] ?? 0);
            if (!$paid && (array_filter(array_intersect_key($features, array_flip($flags))) || ($freelancer && $features['brief_daily']))) {
                throw ValidationException::withMessages(['price_cents' => 'These tools require a paid plan.']);
            }
            $extras = array_values(array_filter(array_map('trim', preg_split('/\R/u', $data['benefits'] ?? '')), 'strlen'));
            $features['extras'] = $extras;
            $features['benefits'] = array_values(array_unique([...$this->permissions($features, $base), ...$extras]));
            $plan->features = $features;
        }
        $plan->fill($base)->save();
    }

    private function permissions(array $features, array $base): array
    {
        if ($base['audience'] === 'company') {
            $jobs = $features['job_limit'];
            return array_filter([
                $jobs ? $jobs.' active job '.str('listing')->plural($jobs) : 'Review existing job applications',
                $features['delivery_ai'] ? 'AI delivery review' : null,
                $features['compare_applicants'] ? 'AI applicant comparison' : null,
            ]);
        }
        $briefs = $features['brief_daily'];
        return array_filter([
            'Showcase your work and apply for jobs',
            $features['cv_lab'] ? 'CV Lab with Word and PDF export' : null,
            $briefs ? $briefs.' AI '.str('brief')->plural($briefs).' a day' : null,
            $features['pulse_ai'] ? 'Project Pulse AI' : null,
            $features['visibility_insights'] ? 'Profile insights' : null,
            $base['boost_weight'] ? 'Discovery boost +'.$base['boost_weight'] : null,
            $base['gives_badge'] ? 'Badge for verified profiles' : null,
        ]);
    }
}
