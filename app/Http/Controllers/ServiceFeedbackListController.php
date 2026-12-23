<?php

namespace App\Http\Controllers;

use App\Models\ServiceFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ServiceFeedbackListController extends Controller
{
    /**
     * Sidebar "Feedback": service feedback forms submitted from WhatsApp.
     */
    public function index(Request $request)
    {
        if (!checkRights('USER_FEEDBACK_ROLE_VIEW')) {
            abort(403, 'You do not have rights to view Feedback.');
        }

        if ($request->ajax()) {
            $list = ServiceFeedback::with(['amcMaster', 'service'])->select('service_feedbacks.*');

            if (!empty($request->startDate) && !empty($request->endDate)) {
                $list->whereBetween(DB::raw('DATE(service_feedbacks.created_at)'), [$request->startDate, $request->endDate]);
            }

            return DataTables::of($list)
                ->addIndexColumn()
                ->filter(function ($query) use ($request) {
                    if ($request->filled('search.value')) {
                        $keyword = $request->input('search.value');
                        $query->where(function ($q) use ($keyword) {
                            $q->where('service_feedbacks.customer_name', 'like', "%{$keyword}%")
                                ->orWhere('service_feedbacks.mobile', 'like', "%{$keyword}%")
                                ->orWhere('service_feedbacks.issues', 'like', "%{$keyword}%")
                                ->orWhere('service_feedbacks.problem_text', 'like', "%{$keyword}%")
                                ->orWhereHas('amcMaster', function ($sub) use ($keyword) {
                                    $sub->where('amc_display_number', 'like', "%{$keyword}%")
                                        ->orWhere('vehicle_number', 'like', "%{$keyword}%");
                                });
                        });
                    }
                })
                ->addColumn('feedback_date', function ($row) {
                    return $this->formatDateTime('d-m-Y h:i A', $row->created_at);
                })
                ->addColumn('customer_details', function ($row) {
                    return e($row->customer_name ?? '') . '<br>' . e($row->mobile);
                })
                ->addColumn('amc_details', function ($row) {
                    $amc = $row->amcMaster;
                    if (!$amc) {
                        return '-';
                    }
                    return e($amc->amc_display_number) . '<br>' . e($amc->vehicle_number);
                })
                ->addColumn('service_details', function ($row) {
                    $service = $row->service;
                    if (!$service) {
                        return '-';
                    }
                    return 'Service ' . e($service->service_no) . '<br>' . $this->formatDateTime('d-m-Y', $service->service_date);
                })
                ->addColumn('problems', function ($row) {
                    $issues = $row->issues ?? [];
                    if (empty($issues)) {
                        return '-';
                    }
                    return '<ul class="mb-0 ps-3"><li>' . implode('</li><li>', array_map('e', $issues)) . '</li></ul>';
                })
                ->addColumn('comment', function ($row) {
                    return $row->problem_text ? nl2br(e($row->problem_text)) : '-';
                })
                ->orderColumn('feedback_date', function ($query, $order) {
                    $query->orderBy('service_feedbacks.created_at', $order);
                })
                ->rawColumns(['customer_details', 'amc_details', 'service_details', 'problems', 'comment'])
                // Send only the table columns, not the related models (they include user data)
                ->only(['DT_RowIndex', 'feedback_date', 'customer_details', 'amc_details', 'service_details', 'problems', 'comment'])
                ->make(true);
        }

        return view('service-feedback-list');
    }
}
