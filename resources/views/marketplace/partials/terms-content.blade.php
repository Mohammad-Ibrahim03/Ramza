<h2>Payment and delivery</h2>
<p>The client pays a 50% deposit before work begins. The original files are available after the remaining balance settles. The invoice records the accepted scope, fee and deadline.</p>
<h2>Use of the work</h2>
<p>{{ config('marketplace.no_use_agreement') }}</p>
<h2>Disputes</h2>
<p>Either party can dispute scope or delivery during active work, while waiting for final payment or within 24 hours after release. Freelancers can report nonpayment 72 hours after delivery. Support can resume the previous stage with the remaining review time, or close the project and allocate the held balance. On-time settlement earns 50 points plus 0 to 20 points in steps of five for one to five stars for each eligible project. Late settlement deducts 60 points and freelancer cancellation deducts 100. Dispute closure deducts 100 freelancer points for freelancer responsibility, 60 for shared responsibility and zero for client responsibility or no fault.</p>
@if(!in_array(auth()->user()?->role, ['admin', 'support'], true))
    <h2>Cookies and analytics</h2>
    <p>Essential cookies keep you signed in and protect forms. You can change your analytics choice at any time.</p>
    @auth
        <a class="text-link" href="{{ route('account.show') }}#analytics-settings">Manage analytics in account settings</a>
    @else
        <button type="button" class="btn btn-outline-primary" aria-controls="analytics-consent" data-cookie-settings>Cookie preferences</button>
    @endauth
@endif

<p class="mt-3"><a class="text-link" href="{{ route('terms') }}">Read all terms and policies</a></p>
