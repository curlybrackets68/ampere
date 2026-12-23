<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\AmcMaster;
use App\Models\ServiceDetail;
use App\Models\ServiceFeedback;
use App\Models\SystemLogs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ServiceFeedbackController extends Controller
{
    /**
     * Webhook for the service feedback WhatsApp Flow.
     * Set in msgx: Flow "Feedback_from_new" → Builder → Post Submit Action → Webhook URL.
     *
     * msgx sends event "flow.submitted" with the form's own answers in "response_json", e.g.
     *   "screen_one_field_179...": ["vehicle_not_delivered_on_time", "washing_not_done_properly"]  (checkboxes)
     *   "screen_one_field_179...": "Not proper service"                                           (text)
     * Field ids change if the Flow is rebuilt, so checkboxes are matched by option text.
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();

        Log::info('Service Feedback Webhook:', $payload);

        if (($payload['event'] ?? '') !== 'flow.submitted') {
            return response()->json(['status' => false, 'message' => 'Not a form submission']);
        }

        $mobile = substr(preg_replace('/\D/', '', $payload['phone'] ?? ''), -10);

        $answers = $payload['response_json'] ?? [];
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?: [];
        }

        // "washing_not_done_properly" / "Washing not done properly" → "washing not done properly"
        $normalize = function ($text) {
            return strtolower(preg_replace('/\s+/', ' ', trim(str_replace('_', ' ', (string) $text))));
        };

        $issueLabels = [];
        foreach (ServiceFeedback::ISSUES as $label) {
            $issueLabels[$normalize($label)] = $label;
        }

        $issues = [];
        $texts = [];
        foreach ($answers as $key => $value) {
            if ($key === 'flow_token') {
                continue;
            }

            foreach ((array) $value as $item) {
                if (!is_string($item) || trim($item) === '') {
                    continue;
                }

                $normalized = $normalize($item);
                if (isset($issueLabels[$normalized])) {
                    $issues[] = $issueLabels[$normalized];
                } elseif (!is_array($value)) {
                    $texts[] = trim($item); // "Problem faced in service"
                }
            }
        }

        // Customer's AMC and latest completed service, by mobile number
        $amc = strlen($mobile) == 10
            ? AmcMaster::where('contact_number', 'like', '%' . $mobile)->latest('id')->first()
            : null;

        $service = $amc
            ? ServiceDetail::where('amc_id', $amc->id)->where('status', 2)->latest('updated_at')->first()
            : null;

        $feedback = ServiceFeedback::create([
            'amc_id'        => $amc->id ?? null,
            'service_id'    => $service->id ?? null,
            'customer_name' => $amc->customer_name ?? null,
            'mobile'        => $mobile,
            'issues'        => array_values(array_unique($issues)),
            'problem_text'  => $texts ? implode("\n", $texts) : null,
            'raw_response'  => json_encode($payload),
        ]);

        if ($service) {
            SystemLogs::create([
                'inquiry_id' => 0,
                'type'       => 6, // Service Module ID
                'type_id'    => $service->id,
                'remark'     => 'Service Feedback Received (Not Satisfied)',
                'action_id'  => 1,
                'created_by' => 1,
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Feedback saved successfully.',
            'data'    => ['feedback_id' => $feedback->id],
        ]);
    }
}
