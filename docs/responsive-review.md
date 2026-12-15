# Responsive review | 16 December 2026

Chrome rendered 107 Laravel test views across 8 viewport sizes and both themes. All 1,712 final checks passed the selected layout rules.

- Phone sizes were 320 × 568 and 390 × 844.
- Tablet sizes were 768 × 1024, 820 × 1180, 1024 × 768 and 1180 × 820.
- Desktop sizes were 1440 × 900 and 1920 × 1080.

Checks covered page width, visible controls outside the viewport, selected content overflow and overlapping header, navigation and chat controls. The audit allowed scrolling regions, intentionally collapsed labels, truncated conversation names and offstage carousel cards. Additional menu checks covered five widths on representative public, client, admin and freelancer pages.

The browser loaded captured test HTML with local styles and scripts, Bootstrap 5.3.3 and fallback fonts. Remote services, live updates and some media were unavailable in this run. These checks do not certify physical devices, Safari, touch keyboards or every dynamic state.

## Tested views

Each entry is a role and route or a content variant. Company accounts use the client role.

- admin-admin.ads.index
- admin-admin.applications.review
- admin-admin.index
- admin-admin.jobs.index
- admin-admin.jobs.show
- admin-admin.operations
- admin-admin.projects.show
- admin-admin.section
- admin-admin.site.about
- admin-admin.site.landing
- admin-admin.site.notifications.index
- admin-admin.support.index
- admin-admin.support.show
- admin-admin.users.create
- admin-admin.users.edit
- admin-admin.users.index
- admin-admin.users.show
- admin-password.confirm
- client-account-data.show
- client-account.member
- client-account.show
- client-conversations.index
- client-conversations.show
- client-home
- client-jobs.index
- client-jobs.show
- client-landing
- client-notifications.index
- client-projects.delivery-review
- client-projects.show
- client-proposals.show
- client-stripe.checkout
- client-subscriptions.index
- client-subscriptions.review
- client-support.index
- client-talent.index
- client-talent.short
- client-talent.show
- client-tickets.show
- freelancer-account-data.show
- freelancer-account.member
- freelancer-account.show
- freelancer-blocks.edit
- freelancer-calendar.index
- freelancer-conversations.index
- freelancer-conversations.show
- freelancer-cv-lab.index
- freelancer-home
- freelancer-jobs.index
- freelancer-jobs.show
- freelancer-landing
- freelancer-notifications.index
- freelancer-portfolio.create
- freelancer-portfolio.edit
- freelancer-subscriptions.index
- freelancer-subscriptions.review
- freelancer-support.index
- freelancer-talent.short
- freelancer-talent.show
- freelancer-tickets.show
- freelancer-workspace.projects
- guest-about
- guest-admin.login
- guest-applications.create
- guest-landing
- guest-login
- guest-password.request
- guest-password.reset
- guest-register
- guest-support.login
- guest-talent.index
- guest-talent.short
- guest-talent.show
- guest-terms
- support-applications.show
- support-support.desk.admin.applications.review
- support-support.desk.admin.operations
- support-support.desk.admin.projects.show
- support-support.desk.admin.support.index
- support-support.desk.admin.support.show
- support-support.site.about
- support-support.site.landing
- variant-applications
- variant-billing
- variant-catalog
- variant-company
- variant-company-account
- variant-company-conversations
- variant-company-home
- variant-company-jobs
- variant-company-notifications
- variant-company-subscriptions
- variant-disputes
- variant-graduate
- variant-individual
- variant-marketplace-records
- variant-moderation
- variant-portfolio-grid
- variant-portfolio-mosaic
- variant-project-0
- variant-projects
- variant-register
- variant-reported-reviews
- variant-student
- variant-support-applications
- variant-support-disputes
- variant-support-reported-reviews

## Follow-up touch review

Chrome touch emulation covered 22 page variants at 320, 390, 768, 820 and 1024 px. The final sequential run measured 110 page/width pairs. The checks included opening and closing staff navigation, switching available record layouts, measuring table content and tapping ten representative row targets. The harness intercepted the row actions before navigation or writes. The public application still requires physical iOS and Android acceptance testing. This review excludes printed agreements and email tables.
