# RAMZA memberships

| Audience | Plan | USD/month | Included |
| --- | --- | ---: | --- |
| Freelancer | Free | 0 | Public profile, portfolio, job applications, messaging, proposals and invoices |
| Freelancer | Studio | 15 | Free features, Brief Assistant, profile reach, impressions, visit trends and a talent discovery boost |
| Freelancer | Pro | 29 | Studio features and a stronger talent discovery boost |
| Company | Hire | 29 | One active job listing, application management and applicant profiles and CVs |
| Company | Agency | 59 | Up to five active job listings and side-by-side comparison of applicants on each results page |

Membership cards show plan benefits on the landing and account membership pages. The landing displays one group per audience. Cards lift and glow on pointer interaction and respect the system reduced-motion preference.

## Rules and data

- The current schema stores plans in `plans` and membership history in `subscriptions`. The `plans.features` JSON contains card benefits, the company job limit and the Agency comparison permission.
- Active listings are jobs that have not been soft deleted. Existing listings stay visible if a company moves to a lower tier. Further publishing is blocked until the count is below its plan limit. Removing a listing frees a slot.
- Agency applicant comparison is available only to the company account that owns the opening. It uses applications on the current page.
- Basic profile views stay available on Free. Paid freelancer accounts see the additional visibility figures and can use the existing Brief Assistant. The existing verified badge still requires an independently verified profile.
- Company plans cover hiring through the job board. Proposal approval and invoice access follow project participation. Studio and Pro share the same Brief Assistant and visibility insights. Pro adds a higher discovery ranking weight. Placement depends on ranking and the selected sort.
- Delivery Proof and its proposed monthly quotas are outside this release. Pro and Agency cards advertise the features available now.
- Free activation does not require Stripe. Paid checkouts use the existing monthly Stripe Sandbox flow. Companies on custom plans without a job limit retain their existing posting behavior.

## Applying the catalogue

Run `php artisan db:seed --class=MembershipPlanSeeder` to install or refresh the five standard plans. The seeder updates them by code and preserves their IDs, custom plans and subscription history. `company-team` remains the code for Hire. Re-running the seeder reapplies the standard definitions, including seeded prices and benefits.
