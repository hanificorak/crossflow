@props(['installment'])
@php $paid = $installment->paid_at !== null; @endphp
<form method="post" action="{{ route('installments.pay', $installment) }}" @if ($paid) data-confirm="{{ __('Mark this installment as unpaid?') }}" @endif>
    @csrf
    @method('PUT')
    <input type="hidden" name="paid" value="{{ $paid ? 0 : 1 }}">
    @if ($paid)
        <button class="btn-icon" aria-label="{{ __('Undo payment') }}" title="{{ __('Undo payment') }}"><x-icon name="undo" class="size-4.5" /></button>
    @else
        <button class="btn btn-sm btn-primary"><x-icon name="check" class="size-4" />{{ __('Paid') }}</button>
    @endif
</form>
