<?php

namespace App\Actions\AfterSales;

use App\Contracts\ShippingProvider;
use App\Enums\ReturnStatus;
use App\Exceptions\ShippingUnavailable;
use App\Mail\ReturnUpdateMail;
use App\Models\ReturnRequest;
use Illuminate\Support\Facades\Mail;

/** Approves the request and issues the reverse label paid by the store (docs/05 §5.5 step 3). */
class IssueReverseLabel
{
    public function __construct(private ShippingProvider $provider) {}

    public function __invoke(ReturnRequest $return): void
    {
        try {
            $label = $this->provider->createReverseLabel($return);
            $return->update([
                'status' => ReturnStatus::LabelIssued,
                'reverse_label_id' => $label->labelId,
                'reverse_code' => $label->trackingCode,
                'reverse_label_url' => $label->labelUrl,
            ]);
        } catch (ShippingUnavailable $e) {
            report($e);
            $return->update(['status' => ReturnStatus::Approved]); // the team issues the label from the admin
        }

        Mail::to($return->order->user)->queue(new ReturnUpdateMail($return, 'approved'));
    }
}
