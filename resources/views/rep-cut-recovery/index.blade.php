@extends('layouts.app')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">استرداد عمولات المرتجعات</h5><span
                    class="text-muted mt-1 tx-13 mr-2 mb-0">/ تأكيد استرداد عمولة المندوب</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    @php
        $methodLabels = [
            'cash' => 'استرداد نقدي من المندوب',
            'deduct' => 'خصم من عمولته القادمة',
        ];
    @endphp

    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    @if ($errors->any())
                        <div class="alert alert-outline-danger" role="alert">
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif
                    @if (session()->has('success_created') || session()->has('success_deleted'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "تم حفظ البيانات بنجاح", type: "success" });
                            }
                        </script>
                    @endif

                    @if (!$repCutEnabled)
                        <div class="alert alert-warning mt-3 mb-2">
                            عمولة المندوب غير مفعلة لهذا الفرع، لا توجد عمولات قابلة للاسترداد.
                        </div>
                    @endif

                    <form action="{{ route('rep-cut-recoveries.index') }}" method="GET" class="form-row align-items-end mt-3">
                        <div class="col-md-3">
                            <label for="representative_id">المندوب</label>
                            <select name="representative_id" id="representative_id" class="form-control">
                                <option value="">كل المناديب</option>
                                @foreach ($representatives as $representative)
                                    <option value="{{ $representative->id }}" @selected((int) $representativeId === (int) $representative->id)>{{ $representative->tree4_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="date_from">من تاريخ</label>
                            <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $dateFrom }}">
                        </div>
                        <div class="col-md-2">
                            <label for="date_to">إلى تاريخ</label>
                            <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $dateTo }}">
                        </div>
                        <div class="col-md-2">
                            <label for="status">الحالة</label>
                            <select name="status" id="status" class="form-control">
                                <option value="pending" @selected($status === 'pending')>قيد الانتظار</option>
                                <option value="recovered" @selected($status === 'recovered')>تم الاسترداد</option>
                                <option value="all" @selected($status === 'all')>الكل</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">تصفية</button>
                        </div>
                    </form>

                    <div class="row mt-3">
                        <div class="col-md-4">
                            <div class="card border-primary mb-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-1">إجمالي العمولة</h6>
                                    <h4 class="mb-0">{{ number_format($totals['total'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-success mb-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-1">المسترد</h6>
                                    <h4 class="mb-0">{{ number_format($totals['recovered'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-warning mb-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-1">قيد الانتظار</h6>
                                    <h4 class="mb-0">{{ number_format($totals['pending'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>رقم المردود</th>
                                    <th>التاريخ</th>
                                    <th>المندوب</th>
                                    <th>العميل</th>
                                    <th>إجمالي المردود</th>
                                    <th>العمولة</th>
                                    <th>الحالة</th>
                                    <th>العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($returns as $return)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $return->display_number }}</td>
                                        <td>{{ $return->date }}</td>
                                        <td>{{ $representativeNames->get($return->representative_id) ?? '-' }}</td>
                                        <td>{{ $return->customer->tree4_name ?? '-' }}</td>
                                        <td>{{ number_format($return->total_amount, 2) }}</td>
                                        <td>{{ number_format($return->rep_cut_amount, 2) }}</td>
                                        <td>
                                            @if ($return->recovered && $return->repCutRecovery)
                                                <span class="badge badge-success">تم الاسترداد</span>
                                                <div class="tx-12 text-muted">المسترد: {{ number_format($return->repCutRecovery->amount, 2) }}</div>
                                                <div class="tx-12 text-muted">{{ $methodLabels[$return->repCutRecovery->method] ?? $return->repCutRecovery->method }}</div>
                                                <div class="tx-12 text-muted">{{ $return->repCutRecovery->confirmedBy?->name }} - {{ $return->repCutRecovery->confirmed_at?->format('Y-m-d H:i') }}</div>
                                                @if ($return->repCutRecovery->note)
                                                    <div class="tx-12 text-muted">{{ $return->repCutRecovery->note }}</div>
                                                @endif
                                            @else
                                                <span class="badge badge-warning">قيد الانتظار</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($repCutEnabled && ! $return->recovered && auth()->user()->can('تأكيد استرداد عمولة المندوب'))
                                                <form action="{{ route('rep-cut-recoveries.confirm', $return) }}" method="POST" class="form-row align-items-end">
                                                    @csrf
                                                    <div class="col-auto">
                                                        <select name="method" class="form-control form-control-sm" required>
                                                            <option value="cash">{{ $methodLabels['cash'] }}</option>
                                                            <option value="deduct">{{ $methodLabels['deduct'] }}</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-auto">
                                                        <input type="text" name="note" class="form-control form-control-sm" placeholder="ملاحظة">
                                                    </div>
                                                    <div class="col-auto">
                                                        <button type="submit" class="btn btn-primary btn-sm">تأكيد</button>
                                                    </div>
                                                </form>
                                            @elseif ($return->recovered && auth()->user()->can('إلغاء تأكيد استرداد العمولة'))
                                                <form action="{{ route('rep-cut-recoveries.unconfirm', $return->repCutRecovery) }}" method="POST"
                                                    onsubmit="return confirm('هل تريد إلغاء تأكيد استرداد العمولة؟')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">إلغاء التأكيد</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">لا توجد بيانات في هذه الفترة</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($returns->isNotEmpty())
                                <tfoot>
                                    <tr>
                                        <td colspan="6" class="text-center"><strong>الإجمالي</strong></td>
                                        <td><strong>{{ number_format($totals['total'], 2) }}</strong></td>
                                        <td><strong>مسترد: {{ number_format($totals['recovered'], 2) }}</strong></td>
                                        <td><strong>معلق: {{ number_format($totals['pending'], 2) }}</strong></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
@endsection
