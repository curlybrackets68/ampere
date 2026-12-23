@extends('master')

@section('title')
    Feedback | AMPERE
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
@endsection

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title">Service Feedback</h5>
                            <div class="d-flex justify-content-end">
                                <a class="btn btn-info btn-sm" href="#" id="filterBtn">
                                    <i class="bi bi-funnel-fill align-middle me-1"></i>Filter</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="filter-form" class="d-none">
                                <div class="row mt-3">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Feedback Date</label>
                                            <input type="text" id="datePeriod" class="form-control">
                                        </div>
                                    </div>
                                    <div class="col-md-2" style="margin-top: 31px;">
                                        <button type="button" class="btn btn-primary" id="searchReport">Search</button>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive mt-3">
                                <table class="table table-bordered table-hover" style="width:100%" id="feedbackListTable">
                                    <thead>
                                        <tr>
                                            <th style="text-align: left;">Sr. No</th>
                                            <th style="text-align: left;">Date</th>
                                            <th style="text-align: left;">Customer</th>
                                            <th style="text-align: left;">AMC / Vehicle</th>
                                            <th style="text-align: left;">Service</th>
                                            <th style="text-align: left;">Problems</th>
                                            <th style="text-align: left;">Problem Faced In Service</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#datePeriod').daterangepicker({
                locale: {
                    format: 'DD-MM-YYYY'
                },
                startDate: moment().startOf('month'),
                endDate: moment().endOf('month')
            });

            // All feedback by default; the date filter is applied with "Search"
            feedbackList({});
        });

        $(document).on('click', '#filterBtn', function(e) {
            e.preventDefault();
            $('#filter-form').toggleClass('d-none');
        });

        $(document).on('click', '#searchReport', function() {
            let picker = $('#datePeriod').data('daterangepicker');
            feedbackList({
                startDate: picker.startDate.format('YYYY-MM-DD'),
                endDate: picker.endDate.format('YYYY-MM-DD'),
            });
        });

        function feedbackList(filter) {
            $('#feedbackListTable').DataTable({
                serverSide: true,
                processing: true,
                destroy: true,
                responsive: true,
                ajax: {
                    url: '{{ route('service-feedback.index') }}',
                    data: filter
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'id',
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'feedback_date',
                        name: 'feedback_date',
                        searchable: false
                    },
                    {
                        data: 'customer_details',
                        name: 'customer_details',
                        orderable: false
                    },
                    {
                        data: 'amc_details',
                        name: 'amc_details',
                        orderable: false
                    },
                    {
                        data: 'service_details',
                        name: 'service_details',
                        orderable: false
                    },
                    {
                        data: 'problems',
                        name: 'problems',
                        orderable: false
                    },
                    {
                        data: 'comment',
                        name: 'comment',
                        orderable: false
                    }
                ],
                order: [
                    [1, 'desc']
                ],
            });
        }
    </script>
@endsection
