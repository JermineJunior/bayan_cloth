@extends('layouts.app')

@section('css')
    <!-- Owl-carousel css -->
    <link href="{{ URL::asset('assets/plugins/owl-carousel/owl.carousel.css') }}" rel="stylesheet" />
    <!-- Maps css -->
    <link href="{{ URL::asset('assets/plugins/jqvmap/jqvmap.min.css') }}" rel="stylesheet">
@endsection

@section('page-header')
    <!-- breadcrumb -->
    &nbsp;
    <!-- /breadcrumb -->
    <style>
        i{
            margin-left: 5px
        }
    </style>
@endsection

@section('content')
    @php
        $monthName = \Carbon\Carbon::now()->locale('ar')->monthName; // الحصول على اسم الشهر باللغة العربية
    @endphp

    <div class="row row-sm mb-3">
        <div class="col-12 d-flex flex-wrap">
            @can('اضافة فاتورة مبيعات')
                <a class="btn btn-primary ml-2" href="{{ route('sale_invoice.create', ['type' => 'wholesale']) }}">
                    <i class="fa fa-plus"></i> فاتورة مبيعات جديدة
                </a>
            @endcan
            @can('اضافة فاتورة مشتريات')
                <a class="btn btn-danger" href="{{ route('purchase_invoice.create') }}">
                    <i class="fa fa-plus"></i> فاتورة مشتريات جديدة
                </a>
            @endcan
        </div>
    </div>

    <!-- row -->
    <div class="row row-sm">
        <!-- Card for Assets -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card overflow-hidden sales-card bg-primary-gradient">
                <div class="pl-3 pt-3 pr-3 pb-2 pt-0">
                    <h4 class="mb-3 tx-12 text-white"><i class="fa fa-shopping-cart"></i>عدد المبيعات في شهر
                        {{ $monthName }}</h4>
                    <div class="d-flex">
                        <div class="">
                            <p class="tx-16 font-weight-bold mb-1 text-white">
                                عدد المبيعات :{{ $totalSales }}
                            </p>
                        </div>
                    </div>
                </div>
                <span id="compositeline" class="pt-1">5,9,5,6,4,12,18,14,10,15,12,5,8,5,12,5,12,10,16,12</span>
            </div>
        </div>
        <!-- Card for Liabilities -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card overflow-hidden sales-card bg-danger-gradient">
                <div class="pl-3 pt-3 pr-3 pb-2 pt-0">
                    <h4 class="mb-3 tx-12 text-white"><i class="fas fa-truck"></i>عدد المشتريات في شهر {{ $monthName }}
                    </h4>
                    <div class="d-flex">
                        <div class="">
                            <p class="tx-16 font-weight-bold mb-1 text-white">
                                عدد المشتريات :{{ $totalPurchases }}
                            </p>
                        </div>
                    </div>
                </div>
                <span id="compositeline2" class="pt-1">3,2,4,6,12,14,8,7,14,16,12,7,8,4,3,2,2,5,6,7</span>
            </div>
        </div>
        <!-- Card for Revenues -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card overflow-hidden sales-card bg-success-gradient">
                <div class="pl-3 pt-3 pr-3 pb-2 pt-0">
                    <h4 class="mb-3 tx-12 text-white"><i class="fas fa-reply"></i>عدد مردودات المبيعات في شهر
                        {{ $monthName }}</h4>
                    <div class="d-flex">
                        <div class="">
                            <p class="tx-16 font-weight-bold mb-1 text-white">
                                عدد مردودات المبيعات :{{ $totalSalesReturns }}
                            </p>
                        </div>
                    </div>
                </div>
                <span id="compositeline3" class="pt-1">5,10,5,20,22,12,15,18,20,15,8,12,22,5,10,12,22,15,16,10</span>
            </div>
        </div>
        <!-- Card for expense -->
        <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12">
            <div class="card overflow-hidden sales-card bg-warning-gradient">
                <div class="pl-3 pt-3 pr-3 pb-2 pt-0">
                    <h4 class="mb-3 tx-12 text-white"><i class="fas fa-reply-all"></i>عدد مردودات المشتريات في شهر
                        {{ $monthName }}</h4>
                    <div class="d-flex">
                        <div class="">
                            <p class="tx-14 font-weight-bold mb-1 text-white">
                                عدد مردودات المشتريات :{{ $totalPurchaseReturns }}
                            </p>
                        </div>
                    </div>
                </div>
                <span id="compositeline4" class="pt-1">5,9,5,6,4,12,18,14,10,15,12,5,8,5,12,5,12,10,16,12</span>
            </div>
        </div>

    </div>
    <!-- row closed -->

    <!-- row: latest invoices -->
    <div class="row row-sm">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-transparent pd-b-0 pd-t-20 bd-b-0">
                    <h4 class="card-title mb-0">آخر فواتير المبيعات</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>رقم الفاتورة</th>
                                    <th>العميل</th>
                                    <th>التاريخ</th>
                                    <th>الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($latestSales as $sale_invoice)
                                    <tr>
                                        <td>
                                            <a href="{{ route('sale_invoice.pdf', $sale_invoice->id) }}">{{ $sale_invoice->invoice_number }}</a>
                                        </td>
                                        <td>{{ $sale_invoice->customer->tree4_name ?? '-' }}</td>
                                        <td>{{ $sale_invoice->date }}</td>
                                        <td>{{ number_format($sale_invoice->total_amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center">لا توجد فواتير</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-transparent pd-b-0 pd-t-20 bd-b-0">
                    <h4 class="card-title mb-0">آخر فواتير المشتريات</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>رقم الفاتورة</th>
                                    <th>المورد</th>
                                    <th>التاريخ</th>
                                    <th>الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($latestPurchases as $purchase_invoice)
                                    <tr>
                                        <td>
                                            <a href="{{ route('purchase_invoice.show', $purchase_invoice->id) }}">{{ $purchase_invoice->invoice_number }}</a>
                                        </td>
                                        <td>{{ $purchase_invoice->supplier->tree4_name ?? '-' }}</td>
                                        <td>{{ $purchase_invoice->date }}</td>
                                        <td>{{ number_format($purchase_invoice->total_amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center">لا توجد فواتير</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- row closed -->

    <!-- row opened -->
    <div class="row row-sm">
        <!-- Chart for Cash Box -->
        <div class=" col-xl-12">
            <div class="card">
                <div class="card-header bg-transparent pd-b-0 pd-t-20 bd-b-0">
                    <h4 class="card-title mb-0"> إحصائية توضح المبيعات في هذه السنة </h4>
                </div>
                <div class="card-body" style="width: 98%">
                    {!! $salesChart->container() !!}
                </div>
            </div>
        </div>

        <div class=" col-xl-12">
            <div class="card">
                <div class="card-header bg-transparent pd-b-0 pd-t-20 bd-b-0">
                    <h4 class="card-title mb-0"> إحصائية توضح المشتريات في هذه السنة </h4>
                </div>
                <div class="card-body" style="width: 98%">
                    {!! $purchaseChart->container() !!}
                </div>
            </div>
        </div>

        <!-- Chart for Bank Cash -->
        <div class="col-md-6 col-lg-12 col-xl-6">
            <div class="card card-dashboard-map-one">
                <h4 class="card-title mb-0">إحصائية توضح مقارنة بين المبيعات ومردودات المبيعات في هذا الشهر</h4>
                <div style="width: 102.5%">
                    {!! $salesComparisonChart->container() !!}
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-12 col-xl-6">
            <div class="card card-dashboard-map-one">
                <h4 class="card-title mb-0">إحصائية توضح مقارنة بين المشتريات ومردودات المشتريات في هذا الشهر</h4>
                <div style="width: 102.5%">
                    {!! $purchaseComparisonChart->container() !!}
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>
    <!-- row closed -->
@endsection

@section('js')
    <!-- Internal Chart.bundle js -->
    <script src="{{ URL::asset('assets/plugins/chart.js/Chart.bundle.min.js') }}"></script>
    <!-- Moment js -->
    <script src="{{ URL::asset('assets/plugins/raphael/raphael.min.js') }}"></script>
    <!-- Internal Flot js -->
    <script src="{{ URL::asset('assets/plugins/jquery.flot/jquery.flot.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/jquery.flot/jquery.flot.pie.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/jquery.flot/jquery.flot.resize.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/jquery.flot/jquery.flot.categories.js') }}"></script>
    <script src="{{ URL::asset('assets/js/dashboard.sampledata.js') }}"></script>
    <script src="{{ URL::asset('assets/js/chart.flot.sampledata.js') }}"></script>
    <!-- Internal Apexchart js -->
    <script src="{{ URL::asset('assets/js/apexcharts.js') }}"></script>
    <!-- Internal Map -->
    <script src="{{ URL::asset('assets/plugins/jqvmap/jquery.vmap.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/jqvmap/maps/jquery.vmap.usa.js') }}"></script>
    <script src="{{ URL::asset('assets/js/modal-popup.js') }}"></script>
    <!-- Internal index js -->
    <script src="{{ URL::asset('assets/js/index.js') }}"></script>
    <script src="{{ URL::asset('assets/js/jquery.vmap.sampledata.js') }}"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    {!! $salesChart->script() !!}
    {!! $purchaseChart->script() !!}
    {!! $salesComparisonChart->script() !!}
    {!! $purchaseComparisonChart->script() !!}
@endsection
