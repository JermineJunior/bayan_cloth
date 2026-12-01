@extends('layouts.app')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إقفالات اليوم</h5><span
                    class="text-muted mt-1 tx-13 mr-2 mb-0">/ قائمة الإقفالات</span>
            </div>
        </div>
        <a href="{{ route('day-close.index') }}" class="btn btn-outline-primary btn-sm">إقفال اليوم</a>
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
                    @if (session()->has('success_deleted'))
                        <script>
                            window.onload = function() {
                                notif({ msg: "تم حفظ البيانات بنجاح", type: "success" });
                            }
                        </script>
                    @endif

                    <form action="{{ route('day-close.list') }}" method="GET" class="form-row align-items-end mt-3">
                        <div class="col-md-3">
                            <label for="user_id">المستخدم</label>
                            <select name="user_id" id="user_id" class="form-control">
                                <option value="">الكل</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" @selected($userId === (int) $user->id)>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="date_from">من تاريخ</label>
                            <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $dateFrom }}">
                        </div>
                        <div class="col-md-3">
                            <label for="date_to">إلى تاريخ</label>
                            <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $dateTo }}">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">تصفية</button>
                            <a href="{{ route('day-close.list') }}" class="btn btn-secondary">مسح</a>
                        </div>
                    </form>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>المستخدم</th>
                                    <th>التاريخ</th>
                                    <th>المبيعات</th>
                                    <th>المردودات</th>
                                    <th>الآجل</th>
                                    <th>صافي الكاش</th>
                                    <th>صافي البنك</th>
                                    <th>تاريخ الإقفال</th>
                                    <th>العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($closings as $closing)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $closing->user?->name }}</td>
                                        <td>{{ $closing->date?->format('Y-m-d') }}</td>
                                        <td>{{ number_format((float) $closing->sales_total, 2) }}</td>
                                        <td>{{ number_format((float) $closing->returns_total, 2) }}</td>
                                        <td>{{ number_format((float) $closing->credit_total, 2) }}</td>
                                        <td>{{ number_format((float) $closing->cash_net, 2) }}</td>
                                        <td>{{ number_format((float) $closing->bank_net, 2) }}</td>
                                        <td>{{ $closing->confirmed_at?->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <a class="btn btn-outline-info btn-sm"
                                                href="{{ route('day-close.index', ['date' => $closing->date?->toDateString(), 'user_id' => $closing->user_id]) }}"
                                                title="عرض"><i class="fa fa-eye"></i></a>
                                            @can('إلغاء إقفال اليوم')
                                                <form action="{{ route('day-close.unconfirm', $closing) }}" method="POST"
                                                    class="d-inline" onsubmit="return confirm('هل تريد إلغاء إقفال هذا اليوم؟')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="إلغاء الإقفال">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="text-center">لا توجد إقفالات</td></tr>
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
