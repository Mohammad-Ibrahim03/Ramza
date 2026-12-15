# RAMZA | MySQL schema reference

37 physical tables. 27 marketplace tables and 10 Laravel/Sanctum foundation tables, including the adapted users table. The SQL view v_find_talent is counted separately. Only metadata was read. No customer rows are included.

## Marketplace tables

### analytics_events

Page impressions, dwell measurements and product telemetry.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `user_id` | `char(36)` | YES | — | Identifier for user. See the relation list for enforced keys. |
| `session_id` | `char(36)` | NO | — | Identifier for session. See the relation list for enforced keys. |
| `event` | `varchar(191)` | NO | MUL | Event for this analytics events record. |
| `path` | `text` | YES | — | Path for this analytics events record. |
| `duration_ms` | `int(11)` | YES | — | Time measurement in milliseconds. |
| `props` | `longtext` | NO | — | Structured analytics properties. |
| `created_at` | `datetime` | NO | PRI | Time of created. |

### applications

Graduate and student onboarding, documents, adjudication and account link.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `applicant_email` | `varchar(255)` | NO | MUL | Applicant email for this applications record. |
| `applicant_name` | `text` | NO | — | Applicant name for this applications record. |
| `user_id` | `char(36)` | YES | MUL | References `users.id`. |
| `kind` | `enum('student','graduate')` | NO | — | Kind for this applications record. |
| `cv_url` | `text` | YES | — | Profile or onboarding document reference. |
| `portfolio_url` | `text` | YES | — | Portfolio url for this applications record. |
| `documents` | `longtext` | NO | — | JSON references and checksums for uploaded onboarding material. |
| `ai_result` | `longtext` | YES | — | JSON onboarding document analysis evidence and outcome. |
| `status` | `enum('pending','approved','rejected')` | NO | MUL | Lifecycle state for the owning entity. |
| `submitted_at` | `datetime` | NO | — | Time of submitted. |
| `due_at` | `datetime` | NO | — | Time of due. |
| `decided_at` | `datetime` | YES | — | Time of decided. |
| `decided_by` | `char(36)` | YES | MUL | References `users.id`. |
| `reject_reason` | `text` | YES | — | Reject reason for this applications record. |
| `barred_until` | `datetime` | YES | — | Barred until for this applications record. |
| `pending_email` | `varchar(255)` | YES | UNI | Pending email for this applications record. |

### audit_logs

Append-oriented activity and traceability for domain actions.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `actor_id` | `char(36)` | YES | MUL | References `users.id`. |
| `action` | `text` | NO | — | Action for this audit logs record. |
| `entity` | `varchar(191)` | NO | MUL | Entity for this audit logs record. |
| `entity_id` | `varchar(191)` | NO | — | Identifier for entity. See the relation list for enforced keys. |
| `details` | `longtext` | NO | — | Structured audit context specific to the event. |
| `created_at` | `datetime` | NO | — | Time of created. |

### briefs

Submitted client scope, extracted fields, search vector and ranked snapshot.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `client_id` | `char(36)` | NO | MUL | References `users.id`. |
| `description` | `text` | NO | — | User-authored brief, listing, or portfolio description depending on the parent. |
| `deadline_days` | `int(11)` | YES | — | Deadline days for this briefs record. |
| `ai_extracted` | `longtext` | YES | — | JSON structured scope inferred from the submitted brief. |
| `embedding` | `longtext` | YES | — | 128-dimensional search vector for a submitted brief. |
| `matches` | `longtext` | NO | — | JSON candidate identities, scores and positions at the time of search. |
| `created_at` | `datetime` | NO | — | Time of created. |

### client_profiles

Client or company identity details, one extension row per client.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `user_id` | `char(36)` | NO | PRI | References `users.id`. |
| `company_name` | `text` | NO | — | Company name for this client profiles record. |
| `country` | `char(2)` | NO | — | Country for this client profiles record. |
| `website` | `text` | YES | — | Website for this client profiles record. |
| `industry` | `text` | YES | — | Industry for this client profiles record. |

### conversations

Marketplace chat context between a client and freelancer.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `client_id` | `char(36)` | NO | MUL | References `users.id`. |
| `freelancer_id` | `char(36)` | NO | MUL | References `users.id`. |
| `brief_id` | `char(36)` | YES | MUL | References `briefs.id`. |
| `last_message_at` | `datetime` | YES | — | Time of last message. |
| `created_at` | `datetime` | NO | — | Time of created. |
| `brief_key` | `char(36)` | YES | — | Generated non-null grouping key for conversation uniqueness. |

### deliverables

Private deliverable versions, checksums, previews and release records.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `project_id` | `char(36)` | NO | MUL | References `projects.id`. |
| `version` | `int(11)` | NO | — | Version for this deliverables record. |
| `file_url` | `text` | NO | — | File url for this deliverables record. |
| `sha256` | `text` | NO | — | Content checksum for integrity or identity. |
| `uploaded_at` | `datetime` | NO | — | Time of uploaded. |
| `released_at` | `datetime` | YES | — | Time of released. |
| `preview_url` | `text` | YES | — | Preview url for this deliverables record. |

### freelancer_profiles

Public identity, qualifications, portfolio preferences and aggregated standing.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `user_id` | `char(36)` | NO | PRI | References `users.id`. |
| `kind` | `enum('student','graduate')` | NO | — | Kind for this freelancer profiles record. |
| `headline` | `text` | YES | — | Headline for this freelancer profiles record. |
| `bio` | `text` | YES | — | Bio for this freelancer profiles record. |
| `city` | `text` | YES | — | City for this freelancer profiles record. |
| `university` | `text` | YES | — | University for this freelancer profiles record. |
| `skills` | `longtext` | NO | — | JSON list of skill labels in display order. |
| `cv_url` | `text` | YES | — | Profile or onboarding document reference. |
| `portfolio_layout` | `enum('mosaic','grid','story','reel')` | NO | — | Preferred portfolio presentation mode. |
| `is_verified` | `tinyint(1)` | NO | — | Boolean flag for verified. |
| `verified_at` | `datetime` | YES | — | Time of verified. |
| `points` | `int(11)` | NO | — | Points for this freelancer profiles record. |
| `rank` | `enum('bronze','silver','gold','platinum')` | NO | — | Rank for this freelancer profiles record. |
| `rating_avg` | `decimal(3,2)` | NO | — | Rating avg for this freelancer profiles record. |
| `rating_count` | `int(11)` | NO | — | Rating count for this freelancer profiles record. |
| `search_embedding` | `longtext` | YES | — | 128-dimensional hashed word-feature vector for a profile. |
| `public_cv` | `tinyint(1)` | NO | — | Public cv for this freelancer profiles record. |

### freelancer_services

Per-freelancer offerings and pricing for catalogue services.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `freelancer_id` | `char(36)` | NO | PRI | References `freelancer_profiles.user_id`. |
| `service_id` | `int(11)` | NO | PRI | References `services.id`. |
| `price_from_cents` | `int(11)` | NO | — | Price from in currency minor units. |
| `currency` | `char(3)` | NO | — | Currency code associated with the amount. |
| `display_order` | `int(10) unsigned` | NO | — | User-configured ordering of offered services. |

### invoices

Financial and contract snapshot created for an accepted proposal.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `proposal_id` | `char(36)` | NO | UNI | References `proposals.id`. |
| `number` | `varchar(255)` | NO | UNI | Number for this invoices record. |
| `subtotal_cents` | `int(11)` | NO | — | Subtotal in currency minor units. |
| `client_fee_bps` | `int(11)` | NO | — | Client fee in basis points. |
| `freelancer_fee_bps` | `int(11)` | NO | — | Freelancer fee in basis points. |
| `client_total_cents` | `int(11)` | NO | — | Client total in currency minor units. |
| `terms_snapshot` | `longtext` | NO | — | Frozen requirements, parties, agreement and dates at acceptance. |
| `issued_at` | `datetime` | NO | — | Time of issued. |
| `currency` | `char(3)` | NO | — | Currency code associated with the amount. |

### job_applications

Application and private CV snapshot for a company job opening.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `job_opening_id` | `char(36)` | NO | MUL | References `job_openings.id`. |
| `freelancer_id` | `char(36)` | NO | MUL | References `users.id`. |
| `cover_letter` | `text` | NO | — | Cover letter for this job applications record. |
| `created_at` | `timestamp` | NO | — | Time of created. |
| `cv_path` | `varchar(255)` | YES | — | Private, application-specific CV snapshot path. |

### job_openings

Company hiring listings, distinct from Laravel queue jobs.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `client_id` | `char(36)` | NO | MUL | References `users.id`. |
| `title` | `varchar(150)` | NO | — | Title for this job openings record. |
| `description` | `text` | NO | — | User-authored brief, listing, or portfolio description depending on the parent. |
| `created_at` | `timestamp` | NO | — | Time of created. |
| `deleted_at` | `timestamp` | YES | — | Time of deleted. |

### landing_ads

Scheduled sponsor placements and exposure/click counters.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `title` | `varchar(140)` | NO | — | Title for this landing ads record. |
| `sponsor_name` | `varchar(120)` | NO | — | Sponsor name for this landing ads record. |
| `category` | `varchar(70)` | NO | — | Category for this landing ads record. |
| `image_path` | `varchar(255)` | YES | — | Image path for this landing ads record. |
| `target_url` | `varchar(2048)` | NO | — | Target url for this landing ads record. |
| `sort_order` | `smallint(5) unsigned` | NO | — | Sort order for this landing ads record. |
| `starts_at` | `datetime` | YES | — | Time of starts. |
| `ends_at` | `datetime` | YES | — | Time of ends. |
| `deleted_at` | `timestamp` | YES | — | Time of deleted. |
| `impression_count` | `bigint(20) unsigned` | NO | — | Recorded aggregate sponsor impressions. |
| `click_count` | `bigint(20) unsigned` | NO | — | Recorded sponsor redirects. |

### messages

Messages for either a marketplace conversation or a support ticket.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `conversation_id` | `char(36)` | YES | MUL | References `conversations.id`. |
| `ticket_id` | `char(36)` | YES | MUL | References `tickets.id`. |
| `sender_id` | `char(36)` | NO | MUL | References `users.id`. |
| `body` | `text` | NO | — | Body for this messages record. |
| `attachments` | `longtext` | NO | — | JSON metadata for permitted attachment paths and media kinds. |
| `created_at` | `datetime` | NO | — | Time of created. |

### moderation_decisions

Moderator decisions attached to reported audit events.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `audit_log_id` | `bigint(20) unsigned` | NO | PRI | References `audit_logs.id`. |
| `moderator_id` | `char(36)` | NO | MUL | References `users.id`. |
| `decision` | `varchar(32)` | NO | — | Decision for this moderation decisions record. |
| `note` | `text` | YES | — | Note for this moderation decisions record. |
| `decided_at` | `timestamp` | NO | — | Time of decided. |

### notifications

Owner-scoped marketplace feed items and read state.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `user_id` | `char(36)` | NO | MUL | References `users.id`. |
| `type` | `text` | NO | — | Type for this notifications record. |
| `payload` | `longtext` | NO | — | Serialized queue/session data or JSON notification data, depending on table. |
| `read_at` | `datetime` | YES | — | Timestamp at which the owner marked the notification read. |
| `created_at` | `datetime` | NO | — | Time of created. |

### payments

Project payment, refund and tip ledger events.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `project_id` | `char(36)` | NO | MUL | References `projects.id`. |
| `kind` | `enum('deposit','final','payout','refund','commission','tip')` | NO | — | Kind for this payments record. |
| `amount_cents` | `int(11)` | NO | — | Ledger entry amount in currency minor units. |
| `fee_cents` | `int(11)` | NO | — | Fee applied to this ledger event. |
| `status` | `text` | NO | — | Lifecycle state for the owning entity. |
| `provider` | `varchar(191)` | YES | MUL | Provider for this payments record. |
| `provider_ref` | `varchar(191)` | YES | — | Provider identifier used to reconcile this record. |
| `created_at` | `datetime` | NO | — | Time of created. |
| `settled_at` | `datetime` | YES | — | Time of settled. |
| `currency` | `char(3)` | NO | — | Currency code associated with the amount. |

### plans

Membership catalogue, price, visibility boost and feature entitlements.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `int(11)` | NO | PRI | Identifier for this record. |
| `code` | `varchar(255)` | NO | UNI | Code for this plans record. |
| `audience` | `enum('freelancer','company')` | NO | — | Audience for this plans record. |
| `name` | `text` | NO | — | Name for this plans record. |
| `price_cents` | `int(11)` | NO | — | Price in currency minor units. |
| `boost_weight` | `int(11)` | NO | — | Boost weight for this plans record. |
| `gives_badge` | `tinyint(1)` | NO | — | Gives badge for this plans record. |
| `features` | `longtext` | NO | — | JSON entitlement flags, limits and public benefit descriptions. |
| `currency` | `char(3)` | NO | — | Currency code associated with the amount. |
| `deleted_at` | `timestamp` | YES | — | Time of deleted. |

### points_ledger

Point changes used to update freelancer standing.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `freelancer_id` | `char(36)` | NO | MUL | References `freelancer_profiles.user_id`. |
| `project_id` | `char(36)` | YES | MUL | References `projects.id`. |
| `delta` | `int(11)` | NO | — | Delta for this points ledger record. |
| `reason` | `text` | NO | — | Reason for this points ledger record. |
| `created_at` | `datetime` | NO | — | Time of created. |

### portfolio_items

Browsable creative work, source media and visibility state.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `freelancer_id` | `char(36)` | NO | MUL | References `freelancer_profiles.user_id`. |
| `service_id` | `int(11)` | YES | MUL | References `services.id`. |
| `project_id` | `char(36)` | YES | MUL | References `projects.id`. |
| `title` | `text` | NO | — | Title for this portfolio items record. |
| `description` | `text` | YES | — | User-authored brief, listing, or portfolio description depending on the parent. |
| `media_kind` | `enum('image','video_embed','link')` | NO | — | Media kind for this portfolio items record. |
| `media_url` | `text` | NO | — | Media url for this portfolio items record. |
| `cover_url` | `text` | YES | — | Cover url for this portfolio items record. |
| `position` | `int(11)` | NO | — | Position for this portfolio items record. |
| `is_public` | `tinyint(1)` | NO | — | Boolean flag for public. |
| `created_at` | `datetime` | NO | — | Time of created. |
| `storage_path` | `varchar(255)` | YES | — | Storage path for this portfolio items record. |
| `deleted_at` | `timestamp` | YES | — | Time of deleted. |

### projects

Accepted project lifecycle, participants and delivery milestones.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `proposal_id` | `char(36)` | NO | UNI | References `proposals.id`. |
| `client_id` | `char(36)` | NO | MUL | References `users.id`. |
| `freelancer_id` | `char(36)` | NO | MUL | References `users.id`. |
| `status` | `enum('awaiting_deposit','in_progress','delivered','awaiting_final_payment','released','completed','disputed','cancelled')` | NO | MUL | Lifecycle state for the owning entity. |
| `deadline_at` | `datetime` | NO | — | Time of deadline. |
| `deposit_paid_at` | `datetime` | YES | — | Time of deposit paid. |
| `delivered_at` | `datetime` | YES | — | Time of delivered. |
| `final_paid_at` | `datetime` | YES | — | Time of final paid. |
| `released_at` | `datetime` | YES | — | Time of released. |
| `objection_ends_at` | `datetime` | YES | — | Time of objection ends. |
| `completed_at` | `datetime` | YES | — | Time of completed. |
| `client_completed_at` | `timestamp` | YES | — | Time of client completed. |
| `completed_requirements` | `longtext` | YES | — | JSON progress markers for agreed requirement positions. |

### proposals

Scope, price, deadline and acceptance for a proposed engagement.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `conversation_id` | `char(36)` | NO | MUL | References `conversations.id`. |
| `service_id` | `int(11)` | NO | MUL | References `services.id`. |
| `requirements` | `longtext` | NO | — | Ordered JSON tasks proposed for the project. |
| `price_cents` | `int(11)` | NO | — | Price in currency minor units. |
| `ai_min_price_cents` | `int(11)` | NO | — | Ai min price in currency minor units. |
| `currency` | `char(3)` | NO | — | Currency code associated with the amount. |
| `deadline_at` | `datetime` | NO | — | Time of deadline. |
| `status` | `enum('draft','sent','approved','rejected','expired')` | NO | — | Lifecycle state for the owning entity. |
| `no_use_agreement_at` | `datetime` | YES | — | Time of no use agreement. |
| `approved_at` | `datetime` | YES | — | Time of approved. |
| `created_at` | `datetime` | NO | — | Time of created. |

### reviews

Project-backed ratings, reviews and moderation visibility.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `project_id` | `char(36)` | NO | MUL | References `projects.id`. |
| `reviewer_id` | `char(36)` | NO | MUL | References `users.id`. |
| `reviewee_id` | `char(36)` | NO | MUL | References `users.id`. |
| `rating` | `smallint(6)` | NO | — | Rating for this reviews record. |
| `comment` | `text` | YES | — | Comment for this reviews record. |
| `created_at` | `datetime` | NO | — | Time of created. |
| `comment_hidden_at` | `timestamp` | YES | — | Time of comment hidden. |
| `quality_rating` | `tinyint(3) unsigned` | YES | — | Numeric criterion score for quality. |
| `brief_alignment_rating` | `tinyint(3) unsigned` | YES | — | Numeric criterion score for brief alignment. |
| `communication_rating` | `tinyint(3) unsigned` | YES | — | Numeric criterion score for communication. |
| `on_time_delivery_rating` | `tinyint(3) unsigned` | YES | — | Numeric criterion score for on time delivery. |
| `feedback_handling_rating` | `tinyint(3) unsigned` | YES | — | Numeric criterion score for feedback handling. |

### services

Catalogue and minimum-pricing inputs.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `int(11)` | NO | PRI | Identifier for this record. |
| `category` | `text` | NO | — | Category for this services record. |
| `name` | `varchar(255)` | NO | UNI | Name for this services record. |
| `min_price_cents` | `int(11)` | NO | — | Min price in currency minor units. |
| `pricing_rules` | `longtext` | NO | — | JSON per-extra-unit charges for concepts, revisions, deliverables and days. |
| `is_active` | `tinyint(1)` | NO | — | Boolean flag for active. |
| `currency` | `char(3)` | NO | — | Currency code associated with the amount. |
| `deleted_at` | `timestamp` | YES | — | Time of deleted. |

### stripe_checkouts

Internal checkout intent and provider session reconciliation.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `user_id` | `char(36)` | NO | MUL | References `users.id`. |
| `project_id` | `char(36)` | YES | MUL | References `projects.id`. |
| `plan_id` | `int(11)` | YES | MUL | References `plans.id`. |
| `active_scope` | `varchar(100)` | YES | UNI | Checkout scope used to prevent conflicting active intents. |
| `kind` | `varchar(20)` | NO | — | Kind for this stripe checkouts record. |
| `amount_cents` | `int(10) unsigned` | NO | — | Ledger entry amount in currency minor units. |
| `currency` | `char(3)` | NO | — | Currency code associated with the amount. |
| `label` | `varchar(255)` | NO | — | Label for this stripe checkouts record. |
| `stripe_session_id` | `varchar(255)` | YES | UNI | Identifier for stripe session. See the relation list for enforced keys. |
| `created_at` | `timestamp` | YES | — | Time of created. |
| `updated_at` | `timestamp` | YES | — | Time of updated. |

### subscriptions

User membership periods and provider references.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `user_id` | `char(36)` | NO | MUL | References `users.id`. |
| `plan_id` | `int(11)` | NO | MUL | References `plans.id`. |
| `status` | `enum('active','past_due','canceled','expired')` | NO | — | Lifecycle state for the owning entity. |
| `current_period_end` | `datetime` | NO | — | Current period end for this subscriptions record. |
| `provider_ref` | `varchar(191)` | YES | — | Provider identifier used to reconcile this record. |
| `created_at` | `datetime` | NO | — | Time of created. |
| `active_user_id` | `char(36)` | YES | UNI | Generated membership uniqueness key used for an active subscription. |
| `cancel_at_period_end` | `tinyint(1)` | NO | — | Cancel at period end for this subscriptions record. |

### tickets

Project disputes, support work and settlement decision.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `project_id` | `char(36)` | NO | UNI | References `projects.id`. |
| `opened_by` | `char(36)` | NO | MUL | References `users.id`. |
| `reason` | `text` | NO | — | Reason for this tickets record. |
| `status` | `enum('open','in_review','resolved')` | NO | MUL | Lifecycle state for the owning entity. |
| `opened_at` | `datetime` | NO | — | Time of opened. |
| `resolve_by` | `datetime` | YES | — | Resolve by for this tickets record. |
| `freelancer_share_cents` | `int(11)` | YES | — | Freelancer share in currency minor units. |
| `client_refund_cents` | `int(11)` | YES | — | Client refund in currency minor units. |
| `platform_cut_cents` | `int(11)` | YES | — | Platform cut in currency minor units. |
| `resolved_by` | `char(36)` | YES | MUL | References `users.id`. |
| `resolved_at` | `datetime` | YES | — | Time of resolved. |

## Laravel and Sanctum foundation

### cache

General Laravel key-value cache, when the database cache store is selected.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `key` | `varchar(255)` | NO | PRI | Key for this cache record. |
| `value` | `mediumtext` | NO | — | Value for this cache record. |
| `expiration` | `int(11)` | NO | — | Expiration for this cache record. |

### cache_locks

Database-backed lease locks for atomic application operations.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `key` | `varchar(255)` | NO | PRI | Key for this cache locks record. |
| `owner` | `varchar(255)` | NO | — | Owner for this cache locks record. |
| `expiration` | `int(11)` | NO | — | Expiration for this cache locks record. |

### failed_jobs

Queue failure details and payloads for troubleshooting.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `uuid` | `varchar(255)` | NO | UNI | Uuid for this failed jobs record. |
| `connection` | `text` | NO | — | Connection for this failed jobs record. |
| `queue` | `text` | NO | — | Queue for this failed jobs record. |
| `payload` | `longtext` | NO | — | Serialized queue/session data or JSON notification data, depending on table. |
| `exception` | `longtext` | NO | — | Exception for this failed jobs record. |
| `failed_at` | `timestamp` | NO | — | Time of failed. |

### job_batches

Group-level Laravel queue progress and metadata.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `varchar(255)` | NO | PRI | Identifier for this record. |
| `name` | `varchar(255)` | NO | — | Name for this job batches record. |
| `total_jobs` | `int(11)` | NO | — | Total jobs for this job batches record. |
| `pending_jobs` | `int(11)` | NO | — | Pending jobs for this job batches record. |
| `failed_jobs` | `int(11)` | NO | — | Failed jobs for this job batches record. |
| `failed_job_ids` | `longtext` | NO | — | Failed job ids for this job batches record. |
| `options` | `mediumtext` | YES | — | Options for this job batches record. |
| `cancelled_at` | `int(11)` | YES | — | Time of cancelled. |
| `created_at` | `int(11)` | NO | — | Time of created. |
| `finished_at` | `int(11)` | YES | — | Time of finished. |

### jobs

Laravel queue payloads awaiting worker execution.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `queue` | `varchar(255)` | NO | MUL | Queue for this jobs record. |
| `payload` | `longtext` | NO | — | Serialized queue/session data or JSON notification data, depending on table. |
| `attempts` | `tinyint(3) unsigned` | NO | — | Attempts for this jobs record. |
| `reserved_at` | `int(10) unsigned` | YES | — | Time of reserved. |
| `available_at` | `int(10) unsigned` | NO | — | Time of available. |
| `created_at` | `int(10) unsigned` | NO | — | Time of created. |

### migrations

Applied migrations and batch membership.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `int(10) unsigned` | NO | PRI | Identifier for this record. |
| `migration` | `varchar(255)` | NO | — | Migration for this migrations record. |
| `batch` | `int(11)` | NO | — | Batch for this migrations record. |

### password_reset_tokens

Hashed reset token lookup and issuance time.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `email` | `varchar(255)` | NO | PRI | Account or reset identity email. |
| `token` | `varchar(255)` | NO | — | Hashed reset or API token, depending on the table. |
| `created_at` | `timestamp` | YES | — | Time of created. |

### personal_access_tokens

Sanctum hashed API tokens, abilities and expiry.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `bigint(20) unsigned` | NO | PRI | Identifier for this record. |
| `tokenable_type` | `varchar(255)` | NO | MUL | Tokenable type for this personal access tokens record. |
| `tokenable_id` | `char(36)` | NO | — | Identifier for tokenable. See the relation list for enforced keys. |
| `name` | `text` | NO | — | Name for this personal access tokens record. |
| `token` | `varchar(64)` | NO | UNI | Hashed reset or API token, depending on the table. |
| `abilities` | `text` | YES | — | JSON token capability labels. |
| `last_used_at` | `timestamp` | YES | — | Time of last used. |
| `expires_at` | `timestamp` | YES | MUL | Time of expires. |
| `created_at` | `timestamp` | YES | — | Time of created. |
| `updated_at` | `timestamp` | YES | — | Time of updated. |

### sessions

Database-backed browser sessions when selected by configuration.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `varchar(255)` | NO | PRI | Identifier for this record. |
| `user_id` | `char(36)` | YES | MUL | Identifier for user. See the relation list for enforced keys. |
| `ip_address` | `varchar(45)` | YES | — | Ip address for this sessions record. |
| `user_agent` | `text` | YES | — | User agent for this sessions record. |
| `payload` | `longtext` | NO | — | Serialized queue/session data or JSON notification data, depending on table. |
| `last_activity` | `int(11)` | NO | MUL | Last activity for this sessions record. |

### users

Laravel authentication foundation adapted to RAMZA UUIDs, identities and roles.

| Column | MySQL type | Nullable | Key | Meaning |
| --- | --- | --- | --- | --- |
| `id` | `char(36)` | NO | PRI | Identifier for this record. |
| `email` | `varchar(255)` | NO | UNI | Account or reset identity email. |
| `password_hash` | `text` | NO | — | One-way Laravel password hash. |
| `role` | `enum('admin','client','freelancer')` | NO | — | Authorization role. |
| `full_name` | `text` | NO | — | Full name for this users record. |
| `country` | `char(2)` | YES | — | Country for this users record. |
| `locale` | `text` | NO | — | Locale for this users record. |
| `is_active` | `tinyint(1)` | NO | — | Boolean flag for active. |
| `created_at` | `datetime` | NO | — | Time of created. |
| `last_seen_at` | `datetime` | YES | — | Time of last seen. |
| `email_verified_at` | `datetime` | YES | — | Time of email verified. |
| `remember_token` | `varchar(100)` | YES | — | Framework remember-me credential marker. |
| `timezone` | `varchar(64)` | YES | — | Timezone for this users record. |

## Foreign keys

A field may also be used as a logical reference without a physical foreign key. Sanctum token ownership is polymorphic.

- `applications.decided_by` → `users.id`
- `applications.user_id` → `users.id`
- `audit_logs.actor_id` → `users.id`
- `briefs.client_id` → `users.id`
- `client_profiles.user_id` → `users.id`
- `conversations.brief_id` → `briefs.id`
- `conversations.freelancer_id` → `users.id`
- `conversations.client_id` → `users.id`
- `deliverables.project_id` → `projects.id`
- `freelancer_profiles.user_id` → `users.id`
- `freelancer_services.service_id` → `services.id`
- `freelancer_services.freelancer_id` → `freelancer_profiles.user_id`
- `invoices.proposal_id` → `proposals.id`
- `job_applications.freelancer_id` → `users.id`
- `job_applications.job_opening_id` → `job_openings.id`
- `job_openings.client_id` → `users.id`
- `messages.ticket_id` → `tickets.id`
- `messages.sender_id` → `users.id`
- `messages.conversation_id` → `conversations.id`
- `moderation_decisions.moderator_id` → `users.id`
- `moderation_decisions.audit_log_id` → `audit_logs.id`
- `notifications.user_id` → `users.id`
- `payments.project_id` → `projects.id`
- `points_ledger.project_id` → `projects.id`
- `points_ledger.freelancer_id` → `freelancer_profiles.user_id`
- `portfolio_items.project_id` → `projects.id`
- `portfolio_items.service_id` → `services.id`
- `portfolio_items.freelancer_id` → `freelancer_profiles.user_id`
- `projects.freelancer_id` → `users.id`
- `projects.client_id` → `users.id`
- `projects.proposal_id` → `proposals.id`
- `proposals.service_id` → `services.id`
- `proposals.conversation_id` → `conversations.id`
- `reviews.project_id` → `projects.id`
- `reviews.reviewee_id` → `users.id`
- `reviews.reviewer_id` → `users.id`
- `stripe_checkouts.project_id` → `projects.id`
- `stripe_checkouts.plan_id` → `plans.id`
- `stripe_checkouts.user_id` → `users.id`
- `subscriptions.plan_id` → `plans.id`
- `subscriptions.user_id` → `users.id`
- `tickets.resolved_by` → `users.id`
- `tickets.opened_by` → `users.id`
- `tickets.project_id` → `projects.id`

## Derived view and database guards

- `v_find_talent` joins active users, freelancer records and effective subscription/plan data for discovery ranking.
- Migrations also define database triggers around catalogue price floors, invoice snapshot immutability, settled payment preservation, points and rejected applications. The database and Laravel services enforce complementary invariants.
