@if(session('status') || $errors->any())
    <div class="feedback">
        @if(session('status'))<div class="alert alert-success {{ session('status') === 'Stripe checkout confirmed.' ? 'payment-confirmed' : '' }}" role="status">{{ match(session('status')) { 'Stripe checkout confirmed.' => 'Payment confirmed.', 'Waiting for Stripe to confirm payment.' => 'Waiting for payment confirmation.', default => session('status') } }}</div>@endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
    </div>
@endif
