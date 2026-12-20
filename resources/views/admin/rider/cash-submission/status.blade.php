@if ($status == 'pending')
    <span class="badge badgePending"><i class="bi bi-exclamation-triangle"></i> {{ __('Pending') }}</span>
@elseif ($status == 'approved')
    <span class="badge badgeApproved"><i class="bi bi-check2-all"></i> {{ __('Approved') }}</span>
@else
    <span class="badge badgeDenied"><i class="bi bi-x-octagon-fill"></i> {{ __('Rejected') }}</span>
@endif
