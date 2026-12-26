@php($displayPrefs = \App\Support\DisplayPreferences::read($account))
<section class="section panel">
    <h2>Display preferences</h2>
    <button type="button" class="btn btn-outline-primary mb-3" data-open-dialog="edit-avatar">Edit profile photo or avatar</button>
    @if($account->role === 'freelancer' && $account->freelancerProfile)
    <form class="form-grid" method="post" action="{{ route('account.display') }}">
        @csrf @method('PATCH')
        <input type="hidden" name="scope" value="portfolio">
        @foreach([
            ['start', 'First view on my public profile', ['overview', 'portfolio'], $displayPrefs['start'] ?? 'overview'],
            ['portfolio_layout', 'Default portfolio layout', ['mosaic', 'grid'], $account->freelancerProfile->portfolio_layout === 'mosaic' ? 'mosaic' : 'grid'],
        ] as [$field, $label, $options, $current])
            <fieldset class="display-choice">
                <legend>{{ $label }}</legend>
                <div>
                    @foreach($options as $option)
                        <label>
                            <input type="radio" name="{{ $field }}" value="{{ $option }}" @checked($current === $option)>
                            <span>{{ ucfirst($option) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <button class="btn btn-primary">Save display preferences</button>
    </form>
        <button type="button" class="btn btn-outline-primary mt-3" data-open-dialog="menu-order" aria-haspopup="dialog" data-order-editor hidden>Reorder workspace menu</button>
        <dialog class="terms-dialog" id="menu-order" aria-labelledby="menu-heading">
            <div class="terms-dialog-header">
                <h2 id="menu-heading">Workspace menu</h2>
                <form method="dialog"><button class="round-arrow" aria-label="Close">&times;</button></form>
            </div>
            <p id="order-help">Drag items or use the up and down keys. Changes apply on this device.</p>
            <div data-order-list aria-describedby="order-help"></div>
            <span class="visually-hidden" role="status" data-order-status></span>
            <div class="menu-actions">
                <button type="button" class="btn btn-outline-primary" data-restore-order>Reset order</button>
                <button type="button" class="btn btn-primary" data-save-order>Save order</button>
            </div>
        </dialog>
    @endif
    <button type="button" class="btn btn-outline-primary mt-3" data-reset-tips>Restore tips on this device</button>
    <p role="status" data-tip-status></p>
</section>
