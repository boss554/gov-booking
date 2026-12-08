<?php

namespace App\Http\Resources;

use App\Models\ScanEvent;
use App\Support\Museum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Needs: ticket, venue, room, scannedBy, gate.
 *
 * @mixin ScanEvent
 */
class ScanEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'result' => $this->result->value,
            'direction' => $this->direction->value,
            'holder_name' => $this->ticket?->holder_name,
            'code_display' => $this->ticket ? $this->ticket->code_display : Museum::formatCode(Museum::normaliseCode($this->raw_code)),
            'venue' => ['slug' => $this->venue->slug, 'name' => $this->venue->name],
            'room' => $this->room?->number,
            'message' => $this->message,
            'reason' => $this->reason?->value,
            'reason_label' => $this->reason?->title(),
            'scanned_by' => [
                'name' => $this->scannedBy?->name,
                'gate_code' => $this->gate?->code,
            ],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    public const RELATIONS = ['ticket', 'venue', 'room', 'scannedBy', 'gate'];
}
