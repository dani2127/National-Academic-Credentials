{{-- Round, tinted icon for one approval-timeline entry (icon and tone from ApprovalWorkflow::ACTION_ICONS) --}}
@props(['workflow'])
<span {{ $attributes->merge(['class' => 'timeline-icon timeline-icon--'.$workflow->action_tone]) }} aria-hidden="true">
    <i class="ph-duotone ph-{{ $workflow->action_icon }}"></i>
</span>
