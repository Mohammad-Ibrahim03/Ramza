# RAMZA | Test cases and results

17 December 2026 · PHP 8.2.12 · PHPUnit 11.5.58 · Isolated MariaDB test database

**118 passed across 22 suites · 2,490 assertions · 2 min 28.693 s · 94 MB peak**

Each row uses the executable TestDox name from the suite. Assertions check individual expectations within a test. The count does not measure browser coverage, production security or successful live payments.

Reproduce with a dedicated empty test database, the testing environment and migrations applied. Run `php vendor/bin/phpunit --testdox` using phpunit.xml. Never point the test connection at production.

## Additional Pages

tests/Feature/AdditionalPagesTest.php

| ID | Test case | Result |
|---|---|---|
| TC-001 | Password and account management pages render | Pass |
| TC-002 | Admin indices require admin ability | Pass |

## Admin Jobs

tests/Feature/AdminJobsTest.php

| ID | Test case | Result |
|---|---|---|
| TC-003 | Admin can find jobs and review their applicants | Pass |

## Admin Marketplace Api

tests/Feature/AdminMarketplaceApiTest.php

| ID | Test case | Result |
|---|---|---|
| TC-004 | Admin api uses existing accounts and catalogue | Pass |
| TC-005 | Dashboard and project details follow the ramza relationships | Pass |

## Ai Isolation

tests/Feature/AiIsolationTest.php

| ID | Test case | Result |
|---|---|---|
| TC-006 | Primary and fallback only receive fixed work terms | Pass |
| TC-007 | Unrecognized fields and identity only inputs stay local | Pass |

## Brief Assistant Resilience

tests/Feature/BriefAssistantResilienceTest.php

| ID | Test case | Result |
|---|---|---|
| TC-008 | Greetings do not spend tokens | Pass |
| TC-009 | Primary throttle switches models and skips primary during cooldown | Pass |

## Cv Lab

tests/Feature/CvLabTest.php

| ID | Test case | Result |
|---|---|---|
| TC-010 | Free and expired members cannot use cv endpoints | Pass |
| TC-011 | Only freelancers can use lab | Pass |
| TC-012 | Profile links are unique stable and used in cv | Pass |
| TC-013 | Settings reserve current and previous links | Pass |
| TC-014 | Cv separates project headings and skill categories | Pass |
| TC-015 | Import export and explicit adoption | Pass |

## Delivery Review

tests/Feature/DeliveryReviewTest.php

| ID | Test case | Result |
|---|---|---|
| TC-016 | Provider throttling pauses subsequent ai requests | Pass |
| TC-017 | Delivery review checks png and reuses only successful matches | Pass |

## Example

tests/Feature/ExampleTest.php

| ID | Test case | Result |
|---|---|---|
| TC-018 | The application returns a successful response | Pass |

## Example

tests/Unit/ExampleTest.php

| ID | Test case | Result |
|---|---|---|
| TC-019 | That true is true | Pass |

## Marketplace Flow

tests/Feature/MarketplaceFlowTest.php

| ID | Test case | Result |
|---|---|---|
| TC-020 | Original zip is not repacked | Pass |
| TC-021 | Portfolio sections are scoped ordered and private | Pass |
| TC-022 | Star work counts distinct consented visits and respects visibility | Pass |
| TC-023 | Search metadata distinguishes campaigns filters and empty pages | Pass |
| TC-024 | Missing public content returns real not found | Pass |
| TC-025 | Search metadata tracks visible images and portfolio navigation | Pass |
| TC-026 | Search metadata and sitemap only publish public work | Pass |
| TC-027 | Login and signup return to the public page that opened them | Pass |
| TC-028 | Client and admin workspace shells load authorized fragments | Pass |
| TC-029 | Existing bootstrap auth signs in demo accounts and applies roles | Pass |
| TC-030 | Applicant rejection enforces sixty days and exposes the date on the signed tracker | Pass |
| TC-031 | Api rejects service prices and proposals below their floor | Pass |
| TC-032 | Demo runs from brief to payout and dashboard counts the ledger | Pass |
| TC-033 | Release dispute pauses review and only support sees reported comments | Pass |
| TC-034 | Stripe dispute rejects unverified refunds and no fault keeps points | Pass |
| TC-035 | Both parties can reopen and only settle the held deposit | Pass |
| TC-036 | Disputes hold payout and only accept a split equal to the ledger | Pass |
| TC-037 | Sanctum tokens read only the owners projects and can be revoked | Pass |
| TC-038 | Stripe project checkout only settles verified amount once | Pass |
| TC-039 | Client can tip after completion and stripe records it once without commission | Pass |
| TC-040 | Stripe membership payment and renewal follow the paid invoice | Pass |
| TC-041 | Proposal and invoice pdfs are private and invoice freezes names | Pass |
| TC-042 | Freelancer workspace pages show contextual statistics | Pass |
| TC-043 | Freelancer calendar reads frozen requirements and persists only owned progress | Pass |
| TC-044 | Profile visibility counts recorded events and excludes the owner | Pass |
| TC-045 | Chat context isolated for parallel projects and extra scope | Pass |
| TC-046 | Staff portals are separate | Pass |

## Marketplace Portal

tests/Feature/MarketplacePortalTest.php

| ID | Test case | Result |
|---|---|---|
| TC-047 | Graduate is approved automatically and can set a password | Pass |
| TC-048 | Uploaded portfolio media respects visibility and ownership | Pass |
| TC-049 | Company job access and applicant cv snapshot | Pass |
| TC-050 | Account export and deletion request stay with the owner | Pass |
| TC-051 | Admin can notify the requester and permanently delete an unlinked account | Pass |
| TC-052 | Profile sections render separately and hide private portfolio work | Pass |
| TC-053 | Registration selection and directory recover from invalid filters | Pass |
| TC-054 | Notification links and older message window | Pass |
| TC-055 | Retired layouts cannot be saved | Pass |
| TC-056 | Profile notifications belong to the viewer and mark read is scoped | Pass |
| TC-057 | Job owner can edit and delete after confirmation | Pass |
| TC-058 | Hire limit releases a slot when a listing is deleted | Pass |
| TC-059 | Applicant comparison requires agency and job ownership | Pass |
| TC-060 | Account deletion protects linked history and removes an unlinked user | Pass |
| TC-061 | Chat can search beyond the first batch and load older messages | Pass |
| TC-062 | Chat can send json and link to the other members profile | Pass |
| TC-063 | Admin pages show section specific statistics | Pass |
| TC-064 | Project lists load a skeleton then offer both record layouts | Pass |
| TC-065 | Admin overview marks the selected reporting period | Pass |
| TC-066 | Freelancer can remove own service offer without deleting catalog service | Pass |
| TC-067 | Management sections load their independent forms | Pass |
| TC-068 | Admin can manage catalog entries without removing their history | Pass |
| TC-069 | Chat images are private and can be sent without a caption | Pass |
| TC-070 | Landing ads are admin managed and only show during their schedule | Pass |
| TC-071 | Job opening sections and plain description | Pass |
| TC-072 | Job sections round trip | Pass |
| TC-073 | Job application owner controls and cv isolation | Pass |
| TC-074 | Portfolio palette editing | Pass |
| TC-075 | Owner removes only the selected profile images | Pass |
| TC-076 | Admin plan permissions follow existing subscription | Pass |
| TC-077 | Company plan limits existing company | Pass |
| TC-078 | Selected work and private reel | Pass |
| TC-079 | Job filters are preserved on the next page | Pass |
| TC-080 | Public review dialog loads batches of eight without duplicates | Pass |
| TC-081 | Public work likes are idempotent and rank landing work | Pass |
| TC-082 | Project pulse only shows the freelancers own projects and settled payments | Pass |
| TC-083 | Account timezone can be saved and cleared | Pass |

## Other Devices

tests/Feature/OtherDevicesTest.php

| ID | Test case | Result |
|---|---|---|
| TC-084 | Support password only keeps admin challenge | Pass |
| TC-085 | Only other sessions and own tokens are removed | Pass |

## Page Authorization

tests/Feature/PageAuthorizationTest.php

| ID | Test case | Result |
|---|---|---|
| TC-086 | Signup requires control of email before checking account details | Pass |
| TC-087 | Hidden and missing pages have one public response | Pass |
| TC-088 | Recovery does not disclose membership | Pass |
| TC-089 | Unexpected error keeps diagnostics out of html and json | Pass |
| TC-090 | Admin tabs identify the current section | Pass |
| TC-091 | Staff routes enforce the assigned role | Pass |
| TC-092 | Private marketplace pages require login and a matching role | Pass |
| TC-093 | Landing talent uses the uploaded freelancer portrait | Pass |
| TC-094 | Inactive accounts lose privileged access to images | Pass |

## Plan Access

tests/Feature/PlanAccessTest.php

| ID | Test case | Result |
|---|---|---|
| TC-095 | Paid upgrades explain added value before payment | Pass |
| TC-096 | Free search and paid pulse fallback | Pass |

## Portfolio Presentation

tests/Unit/PortfolioPresentationTest.php

| ID | Test case | Result |
|---|---|---|
| TC-097 | Named tokens are independent of title and colour count | Pass |
| TC-098 | States follow structure and preserve copy | Pass |

## Release Check

tests/Feature/ReleaseCheckTest.php

| ID | Test case | Result |
|---|---|---|
| TC-099 | Release check flags debug without printing credentials | Pass |

## Request Protection

tests/Feature/RequestProtectionTest.php

| ID | Test case | Result |
|---|---|---|
| TC-100 | Html pages send baseline browser security headers | Pass |
| TC-101 | Guest auth pages disallow storage and referrer sharing | Pass |
| TC-102 | Ip limit rejects requests and sets retry after | Pass |
| TC-103 | Registration has its own limit without blocking login or page reads | Pass |
| TC-104 | Large non multipart requests are rejected before validation | Pass |
| TC-105 | Token endpoint returns json and a two minute retry window | Pass |

## Requested Content

tests/Feature/RequestedContentTest.php

| ID | Test case | Result |
|---|---|---|
| TC-106 | Missing pagination for each workspace | Pass |
| TC-107 | Absent resource routes return not found | Pass |

## Role Integrity

tests/Feature/RoleIntegrityTest.php

| ID | Test case | Result |
|---|---|---|
| TC-108 | Database rejects all twelve role changes and signature replacement | Pass |
| TC-109 | Inconsistent record fails session login remember and bearer checks | Pass |
| TC-110 | Support approval creates a valid freelancer | Pass |

## Staff Mfa

tests/Feature/StaffMfaTest.php

| ID | Test case | Result |
|---|---|---|
| TC-111 | Rfc vectors | Pass |
| TC-112 | Enrollment and lost phone | Pass |
| TC-113 | Bearer tokens | Pass |
| TC-114 | Emergency reset and expired challenge | Pass |
| TC-115 | Invite expiration and throttling | Pass |

## Talent Ranking

tests/Unit/TalentRankingTest.php

| ID | Test case | Result |
|---|---|---|
| TC-116 | Similarity combines with rank score without penalizing missing vectors | Pass |

## Upload Policy

tests/Feature/UploadPolicyTest.php

| ID | Test case | Result |
|---|---|---|
| TC-117 | Zip policy checks nested uploads without extracting | Pass |
| TC-118 | Production upload requires scanner | Pass |

