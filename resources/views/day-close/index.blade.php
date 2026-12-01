@extends('layouts.app')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إقفال اليوم</h5><span
                    class="text-muted mt-1 tx-13 mr-2 mb-0">/ {{ $date }}</span>
            </div>
        </div>
        @can('عرض إقفالات اليوم')
            <a href="{{ route('day-close.list') }}" class="btn btn-outline-info btn-sm">قائمة إقفالات اليوم</a>
        @endcan
    </div>
@endsection

@section('content')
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

                    <form action="{{ route('day-close.index') }}" method="GET" class="form-row align-items-end mt-3">
                        <div class="col-md-3">
                            <label for="date">التاريخ</label>
                            <input type="date" name="date" id="date" class="form-control" value="{{ $date }}">
                        </div>
                        @can('عرض إقفالات اليوم')
                            <div class="col-md-3">
                                <label for="user_id">المستخدم</label>
                                <select name="user_id" id="user_id" class="form-control">
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" @selected((int) $user->id === (int) $userId)>{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endcan
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">تصفية</button>
                        </div>
                    </form>

                    @if ($closing)
                        <div class="alert alert-info mt-3 mb-2">
                            تم الإقفال بواسطة {{ $closing->confirmedBy?->name }} بتاريخ {{ $closing->confirmed_at?->format('Y-m-d H:i') }}
                        </div>
                        @can('إلغاء إقفال اليوم')
                            <form action="{{ route('day-close.unconfirm', $closing) }}" method="POST"
                                onsubmit="return confirm('هل تريد إلغاء إقفال هذا اليوم؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">إلغاء الإقفال</button>
                            </form>
                        @endcan
                    @elseif ($canConfirm)
                        <form action="{{ route('day-close.confirm') }}" method="POST" class="mt-3"
                            onsubmit="return confirm('هل تريد تأكيد إقفال هذا اليوم؟')">
                            @csrf
                            <input type="hidden" name="date" value="{{ $date }}">
                            <button type="submit" class="btn btn-primary">تأكيد الإقفال</button>
                        </form>
                    @endif
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card border-primary mb-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-1">إجمالي المبيعات</h6>
                                    <h4 class="mb-0">{{ number_format((float) $totals['sales_total'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-warning mb-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-1">إجمالي المردودات</h6>
                                    <h4 class="mb-0">{{ number_format((float) $totals['returns_total'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-info mb-0">
                                <div class="card-body text-center">
                                    <h6 class="mb-1">إجمالي الآجل</h6>
                                    <h4 class="mb-0">{{ number_format((float) $totals['credit_total'], 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="font-weight-bold">الخزن</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered text-md-nowrap">
                            <thead>
                                <tr>
                                    <th>اسم الخزنة</th>
                                    <th>مبيعات</th>
                                    <th>مردودات</th>
                                    <th>تحصيلات</th>
                                    <th>الصافي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($totals['accounts']['cash'] as $account)
                                    <tr>
                                        <td>{{ $account['name'] }}</td>
                                        <td>{{ number_format((float) $account['sales'], 2) }}</td>
                                        <td>{{ number_format((float) $account['returns'], 2) }}</td>
                                        <td>{{ number_format((float) $account['payments'], 2) }}</td>
                                        <td>{{ number_format((float) $account['net'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center">لا توجد بيانات</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="4">صافي الكاش</th>
                                    <th>{{ number_format((float) $totals['cash_net'], 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <h5 class="font-weight-bold">البنوك</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered text-md-nowrap">
                            <thead>
                                <tr>
                                    <th>اسم البنك</th>
                                    <th>مبيعات</th>
                                    <th>مردودات</th>
                                    <th>تحصيلات</th>
                                    <th>الصافي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($totals['accounts']['bank'] as $account)
                                    <tr>
                                        <td>{{ $account['name'] }}</td>
                                        <td>{{ number_format((float) $account['sales'], 2) }}</td>
                                        <td>{{ number_format((float) $account['returns'], 2) }}</td>
                                        <td>{{ number_format((float) $account['payments'], 2) }}</td>
                                        <td>{{ number_format((float) $account['net'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center">لا توجد بيانات</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="4">صافي البنك</th>
                                    <th>{{ number_format((float) $totals['bank_net'], 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <h5 class="font-weight-bold">المبيعات</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered text-md-nowrap">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>رقم الفاتورة</th>
                                    <th>العميل</th>
                                    <th>الإجمالي</th>
                                    <th>كاش</th>
                                    <th>بنك</th>
                                    <th>آجل</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($sales as $sale)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $sale['invoice_number'] }}</td>
                                        <td>{{ $sale['customer'] }}</td>
                                        <td>{{ number_format($sale['total_amount'], 2) }}</td>
                                        <td>{{ number_format($sale['cash_amount'], 2) }}</td>
                                        <td>{{ number_format($sale['bank_amount'], 2) }}</td>
                                        <td>{{ number_format($sale['credit'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center">لا توجد فواتير</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <h5 class="font-weight-bold">مردودات المبيعات</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered text-md-nowrap">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>رقم الفاتورة</th>
                                    <th>العميل</th>
                                    <th>الإجمالي</th>
                                    <th>كاش</th>
                                    <th>بنك</th>
                                    <th>آجل</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($returns as $return)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $return['invoice_number'] }}</td>
                                        <td>{{ $return['customer'] }}</td>
                                        <td>{{ number_format($return['total_amount'], 2) }}</td>
                                        <td>{{ number_format($return['cash_amount'], 2) }}</td>
                                        <td>{{ number_format($return['bank_amount'], 2) }}</td>
                                        <td>{{ number_format($return['credit'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center">لا توجد فواتير</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <h5 class="font-weight-bold">التحصيلات</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered text-md-nowrap">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الحساب</th>
                                    <th>النوع</th>
                                    <th>المبلغ</th>
                                    <th>البيان</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($payments as $payment)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $payment['account_name'] }}</td>
                                        <td>{{ $payment['kind'] === 'cash' ? 'خزنة' : 'بنك' }}</td>
                                        <td>{{ number_format($payment['amount'], 2) }}</td>
                                        <td>{{ $payment['description'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center">لا توجد تحصيلات</td></tr>
                                @endforelse
                            </tbody>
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
