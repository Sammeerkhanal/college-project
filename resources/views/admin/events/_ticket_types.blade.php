{{--
    Ticket types editor, shared by the create and edit event forms.
    $rows: array of ['id' => ?, 'name' => , 'price' => , 'quota' => , 'sold' => int]
--}}
@php
    $rows = old('ticket_types', $rows ?? []);
    if (empty($rows)) {
        $rows = [['name' => 'General', 'price' => '', 'quota' => '']];
    }
    $sold = $sold ?? [];
@endphp

<style>
    .tt-head, .tt-row { display: grid; grid-template-columns: 1.4fr 1fr 1fr 40px; gap: 10px; align-items: start; }
    .tt-head { font-size: 11px; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase; color: #6b7280; margin-bottom: 8px; }
    .tt-row { margin-bottom: 10px; }
    .tt-row .input { width: 100%; }
    .tt-remove {
        width: 40px; height: 40px; border-radius: 10px; border: 1px solid #e5e7eb; background: #fff;
        color: #9ca3af; cursor: pointer; font-size: 16px; transition: all 0.15s;
    }
    .tt-remove:hover:not(:disabled) { color: #dc2626; border-color: #fecaca; background: #fff5f5; }
    .tt-remove:disabled { opacity: 0.4; cursor: not-allowed; }
    .tt-add {
        display: inline-flex; align-items: center; gap: 6px; margin-top: 4px;
        padding: 9px 14px; border-radius: 10px; border: 1px dashed #bfdbfe; background: #eff6ff;
        color: #1d4ed8; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit;
    }
    .tt-add:hover { background: #dbeafe; }
    .tt-sold { font-size: 11.5px; color: #6b7280; margin-top: 4px; }
    @media (max-width: 640px) {
        .tt-head { display: none; }
        .tt-row { grid-template-columns: 1fr 1fr; }
        .tt-row > :first-child { grid-column: 1 / -1; }
    }
</style>

<div class="form-card">
    <div class="form-card-header">
        <div class="form-card-icon">🎟️</div>
        <div class="form-card-title">Ticket Types & Pricing</div>
    </div>
    <div class="form-card-body">
        <div class="tt-head">
            <span>Name</span>
            <span>Price ({{ config('sajilo.currency') }})</span>
            <span>Quota</span>
            <span></span>
        </div>

        <div id="ticketTypes">
            @foreach($rows as $i => $row)
            @php $rowSold = isset($row['id']) ? ($sold[$row['id']] ?? 0) : 0; @endphp
            <div class="tt-row">
                <div>
                    @if(!empty($row['id']))
                        <input type="hidden" name="ticket_types[{{ $i }}][id]" value="{{ $row['id'] }}">
                    @endif
                    <input type="text" name="ticket_types[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}"
                           class="input {{ $errors->has("ticket_types.$i.name") ? 'is-invalid' : '' }}"
                           placeholder="e.g. General, VIP" maxlength="60" aria-label="Ticket type name" required>
                    @if($rowSold > 0)<div class="tt-sold">{{ $rowSold }} already booked</div>@endif
                    @error("ticket_types.$i.name")<span class="field-error">⚠ {{ $message }}</span>@enderror
                </div>
                <div>
                    <input type="number" name="ticket_types[{{ $i }}][price]" value="{{ $row['price'] ?? '' }}"
                           class="input {{ $errors->has("ticket_types.$i.price") ? 'is-invalid' : '' }}"
                           placeholder="0 = free" min="0" step="1" aria-label="Price" required>
                    @error("ticket_types.$i.price")<span class="field-error">⚠ {{ $message }}</span>@enderror
                </div>
                <div>
                    <input type="number" name="ticket_types[{{ $i }}][quota]" value="{{ $row['quota'] ?? '' }}"
                           class="input {{ $errors->has("ticket_types.$i.quota") ? 'is-invalid' : '' }}"
                           placeholder="100" min="{{ max(1, $rowSold) }}" step="1" aria-label="Quota" required>
                    @error("ticket_types.$i.quota")<span class="field-error">⚠ {{ $message }}</span>@enderror
                </div>
                <button type="button" class="tt-remove" onclick="removeTicketType(this)" title="{{ $rowSold > 0 ? 'Cannot remove: tickets already booked' : 'Remove this ticket type' }}"
                        aria-label="Remove ticket type" @disabled($rowSold > 0)>✕</button>
            </div>
            @endforeach
        </div>

        @error('ticket_types')<span class="field-error" style="display:block;margin-bottom:8px;">⚠ {{ $message }}</span>@enderror

        <button type="button" class="tt-add" onclick="addTicketType()">＋ Add ticket type</button>
        <span class="field-hint" style="display:block;margin-top:10px;">
            Each type has its own price and number of seats, for example General and VIP. Enter 0 as the price for a free ticket.
        </span>
    </div>
</div>

<template id="ticketTypeTemplate">
    <div class="tt-row">
        <div><input type="text" name="ticket_types[__i__][name]" class="input" placeholder="e.g. General, VIP" maxlength="60" aria-label="Ticket type name" required></div>
        <div><input type="number" name="ticket_types[__i__][price]" class="input" placeholder="0 = free" min="0" step="1" aria-label="Price" required></div>
        <div><input type="number" name="ticket_types[__i__][quota]" class="input" placeholder="100" min="1" step="1" aria-label="Quota" required></div>
        <button type="button" class="tt-remove" onclick="removeTicketType(this)" title="Remove this ticket type" aria-label="Remove ticket type">✕</button>
    </div>
</template>

<script>
    let ticketTypeIndex = {{ count($rows) }};

    function addTicketType() {
        const list = document.getElementById('ticketTypes');
        if (list.children.length >= 10) { alert('An event can have at most 10 ticket types.'); return; }
        const html = document.getElementById('ticketTypeTemplate').innerHTML.replaceAll('__i__', ticketTypeIndex++);
        list.insertAdjacentHTML('beforeend', html);
        list.lastElementChild.querySelector('input').focus();
    }

    function removeTicketType(button) {
        const list = document.getElementById('ticketTypes');
        if (list.children.length <= 1) { alert('An event needs at least one ticket type.'); return; }
        button.closest('.tt-row').remove();
    }
</script>
