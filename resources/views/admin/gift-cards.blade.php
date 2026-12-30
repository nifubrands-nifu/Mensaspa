@extends('layouts.admin')
@section('title','Gift cards')
@section('heading','Gift cards')
@section('content')
<div class="panel">
  <div class="panel__head"><div><h2>Gift card requests and issued cards</h2><p class="muted">Confirm payment only after verifying the payment in your provider or cash records.</p></div></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Code</th><th>Buyer</th><th>Recipient</th><th>Value</th><th>Status</th><th>Created</th><th>Payment confirmation</th></tr></thead>
    <tbody>
    @forelse($cards as $card)
      <tr>
        <td><strong>{{ $card->code }}</strong></td>
        <td>{{ $card->buyer?->name ?? '—' }}</td>
        <td>{{ $card->recipient_name }}<small class="muted" style="display:block">{{ $card->recipient_phone }}</small></td>
        <td>{{ money($card->initial_value_cents) }}</td>
        <td><span class="badge">{{ str_replace('_',' ',ucfirst($card->status)) }}</span>@foreach($card->paymentAttempts as $attempt)<small class="muted" style="display:block">{{ strtoupper($attempt->provider) }} {{ ucfirst($attempt->status) }} · {{ money($attempt->amount_cents) }}{{ $attempt->receipt ? ' · '.$attempt->receipt : '' }}</small>@endforeach</td>
        <td>{{ $card->created_at->format('d M Y H:i') }}</td>
        <td>
          @if($card->status === 'pending_payment')
          <form method="post" action="{{ route('admin.gift-cards.confirm-payment',$card) }}" style="display:grid;gap:6px;min-width:210px">@csrf
            <select name="payment_provider" required><option value="cash">Cash</option><option value="card">Card</option><option value="bank">Bank</option><option value="other">Other</option></select>
            <input name="payment_reference" placeholder="Payment reference" required maxlength="120">
            <button class="btn sm primary" type="submit">Confirm payment & activate</button>
          </form>
          @else
            <small class="muted">{{ $card->payment_provider }} · {{ $card->payment_reference }}</small>
          @endif
        </td>
      </tr>
    @empty <tr><td colspan="7" class="muted">No gift cards yet.</td></tr> @endforelse
    </tbody>
  </table></div>
  {{ $cards->links() }}
</div>
@endsection
