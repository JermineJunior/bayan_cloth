@extends('layouts.app')
@section('css')
    <!-- Internal Data table css -->
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/buttons.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.dataTables.min.css') }}" rel="stylesheet">
    <!--Internal   Notify -->
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
    <style>
        .branch-setting-check {
            display: flex;
            align-items: center;
            gap: 8px;
            padding-left: 0;
            margin-bottom: 8px;
        }

        .branch-setting-check .form-check-input {
            position: static;
            margin: 0;
            flex: 0 0 auto;
        }

        .branch-setting-check .form-check-label {
            margin: 0;
        }
    </style>
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> ادارة الفروع</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    قائمة الفروع</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')
    <!-- row opened -->
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    @if ($errors->any())
                        <div class="alert alert-outline-danger" role="alert">
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span></button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif
                    @if (session()->has('success_created'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: " تم حفط البيانات بنجاح",
                                    type: "success"
                                })
                            }
                        </script>
                    @endif

                    @if (session()->has('success_updated'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: " تم تحديث البيانات بنجاح",
                                    type: "success"
                                })
                            }
                        </script>
                    @endif
                    @if (session()->has('success_deleted'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: " تم حذف البيانات بنجاح",
                                    type: "success"
                                })
                            }
                        </script>
                    @endif

                    <div class="col-sm-6 col-md-8 col-xl-12 mg-t-20">
                        <div class="d-flex justify-content-between gap-2">
                            @can('اضافة فرع')
                                <a class="modal-effect btn btn-primary" data-effect="effect-super-scaled"
                                    data-toggle="modal" href="#addModal">
                                    <i class="fa fa-plus"></i>&nbsp;&nbsp;إضافة فرع
                                </a>
                            @endcan
                    
                            <a href="javascript:history.back()" class="btn btn-warning">
                                <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                            </a>
                        </div>
                    </div>
                    
                    {{-- <p class="tx-12 tx-gray-500 mb-2">Example of Valex Simple Table. <a href="">Learn more</a></p>  --}}
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                                <tr>
                                    <th class="wd-5p border-bottom-0">#</th>
                                    <th class="wd-20p border-bottom-0">الاسم</th>
                                    <th class="wd-15p border-bottom-0">الزيادة القطاعي</th>
                                    <th class="wd-15p border-bottom-0">العمليات </th>

                                </tr>
                            </thead>
                            <tbody>

                                @foreach ($branches as $branch)
                                    <tr data-id="{{ $branch->id }}"
                                        data-enable-delivery-cost="{{ $branch->enable_delivery_cost ? 1 : 0 }}"
                                        data-enable-rep-cut="{{ $branch->enable_rep_cut ? 1 : 0 }}"
                                        data-retail-markup="{{ number_format($branch->retail_markup, 2, '.', '') }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $branch->name }}</td>
                                        <td><span class="badge badge-info">{{ number_format($branch->retail_markup, 2) }}</span></td>
                                        <td>
                                            @can('تعديل الفرع')
                                                <a class="modal-effect btn btn-outline-success btn-sm"
                                                    data-effect="effect-super-scaled" data-toggle="modal" href="#editModal"
                                                    data-id="{{ $branch->id }}" data-name="{{ $branch->name }}"
                                                    data-code="{{ $branch->code }}" title="تعديل">
                                                    <i class="fa fa-edit">
                                                    </i></a>
                                            @endcan
                                            @can('حذف الفرع')
                                                <a class="modal-effect btn btn-outline-danger btn-sm" data-target="#deleteModal"
                                                    data-toggle="modal" href="#deleteModal" data-id="{{ $branch->id }}"
                                                    title="حذف">
                                                    <i class="fa fa-trash">
                                                    </i></a>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!--/div-->

        <!-- Basic modal -->
        <div class="modal" id="addModal">
            <div class="modal-dialog" role="document">
                <div class="modal-content modal-content-demo">
                    <div class="modal-header">
                        <h6 class="modal-title">إضافة فرع جديد </h6><button aria-label="Close" class="close"
                            data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <form id="branchForm" action="{{ route('branch.store') }}" method="post">
                        @csrf
                        <div class="modal-body">
                            <div class="form-group">
                                <span class="tx-danger">*</span><label for="exampleInputEmail1">إسم الفرع </label>
                                <input type="text" name="name" id="name" class="form-control" autocomplete="off" required>
                            </div>
                            <div class="form-group">
                                <label for="code">رمز الفرع (اختياري)</label>
                                <input type="text" name="code" id="code" class="form-control" maxlength="10"
                                    autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label for="retail_markup_add">قيمة الزيادة للبيع القطاعي</label>
                                <input type="number" name="retail_markup" id="retail_markup_add" class="form-control"
                                    min="0" step="0.01" value="0">
                            </div>
                            <div class="form-group">
                                <div class="form-check branch-setting-check">
                                    <input type="checkbox" name="enable_delivery_cost" id="enable_delivery_cost_add"
                                        class="form-check-input" value="1">
                                    <label class="form-check-label" for="enable_delivery_cost_add">تفعيل تكلفة
                                        التوصيل</label>
                                </div>
                                <div class="form-check branch-setting-check">
                                    <input type="checkbox" name="enable_rep_cut" id="enable_rep_cut_add"
                                        class="form-check-input" value="1">
                                    <label class="form-check-label" for="enable_rep_cut_add">تفعيل عمولة
                                        المندوب</label>
                                </div>
                            </div>

                        </div>
                        <div class="modal-footer">
                            <button class="btn ripple btn-primary" type="submit">إضافة </button>
                            <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إغلاق</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- End Basic modal -->

        <div class="modal" id="editModal">
            <div class="modal-dialog" role="document">
                <div class="modal-content modal-content-demo">
                    <div class="modal-header">
                        <h6 class="modal-title">تعديل فرع </h6><button aria-label="Close" class="close"
                            data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <form action="#" method="post" id="edit_branch">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <div class="form-group">
                                <input type="hidden" id="branch_id" value="">
                                <span class="tx-danger">*</span><label>اسم الفرع</label>
                                <input id="name_ed" required type="text" name="name" class="form-control"
                                autocomplete="off" required>
                            </div>
                            <div class="form-group">
                                <label>رمز الفرع (اختياري)</label>
                                <input id="code_ed" type="text" name="code" class="form-control" maxlength="10"
                                    autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label for="retail_markup_ed">قيمة الزيادة للبيع القطاعي</label>
                                <input type="number" name="retail_markup" id="retail_markup_ed" class="form-control"
                                    min="0" step="0.01" value="0">
                            </div>
                            <div class="form-group">
                                <div class="form-check branch-setting-check">
                                    <input type="checkbox" name="enable_delivery_cost" id="enable_delivery_cost_ed"
                                        class="form-check-input" value="1">
                                    <label class="form-check-label" for="enable_delivery_cost_ed">تفعيل تكلفة
                                        التوصيل</label>
                                </div>
                                <div class="form-check branch-setting-check">
                                    <input type="checkbox" name="enable_rep_cut" id="enable_rep_cut_ed"
                                        class="form-check-input" value="1">
                                    <label class="form-check-label" for="enable_rep_cut_ed">تفعيل عمولة
                                        المندوب</label>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn ripple btn-primary" type="submit">تحديث البيانات </button>
                                <button class="btn ripple btn-secondary" data-dismiss="modal"
                                    type="button">إغلاق</button>
                            </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
    </div>
    <!-- row closed -->
    </div>
    {{-- // modal delete alert    --}}
    <div class="modal" id="deleteModal">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content tx-size-sm">
                <div class="modal-body tx-center pd-y-20 pd-x-20">
                    <button aria-label="Close" class="close" data-dismiss="modal" type="button"><span
                            aria-hidden="true">&times;</span></button> <i
                        class="icon icon ion-ios-close-circle-outline tx-100 tx-danger lh-1 mg-t-20 d-inline-block"></i>
                    <form action="branchs/destroy" method="post" id="delete_branch">
                        @csrf
                        @method('DELETE')
                        <h4 class="tx-danger mg-b-20">هل تريد حذف هذا السجل بالفعل ؟</h4>
                        <input type="hidden" id="name" readonly name="name" class="form-control">
                        <p class="mg-b-20 mg-x-20">في حالة الموافقة لا يمكنك التراجع عن هذا الاجراء !</p>
                        <button class="btn ripple btn-danger pd-x-25" type="submit">نعم , حذف السجل</button>
                        <button class="btn ripple btn-secondary" data-dismiss="modal" type="button">إلغاء</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection
@section('js')
    <!-- Internal Data tables -->
    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/responsive.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.bootstrap4.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/jszip.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/pdfmake.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/vfs_fonts.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.html5.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.print.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/buttons.colVis.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/responsive.bootstrap4.min.js') }}"></script>
    <!--Internal  Datatable js -->
    <script src="{{ URL::asset('assets/js/table-data.js') }}"></script>
    {{-- modals  --}}
    <script src="{{ URL::asset('assets/js/modal.js') }}"></script>
    <!--Internal  Notify js -->
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    {{-- form_validation --}}
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.form.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/additional-methods.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/messages_ar.js') }}"></script>

    {{-- delete script  --}}
    <script>
        $(document).ready(function() {
            // Handling data passing to edit and delete modals
            $('#editModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var name = button.data('name');
                var code = button.data('code');
                var row = button.closest('tr');
                var enableDeliveryCost = row.data('enableDeliveryCost');
                var enableRepCut = row.data('enableRepCut');
                var retailMarkup = row.data('retailMarkup');
                var modal = $(this);
                $('#edit_branch').attr('action', '{{ route('branch.update', ':id') }}'.replace(':id',
                    id));
                modal.find('.modal-body #name_ed').val(name);
                modal.find('.modal-body #code_ed').val(code);
                modal.find('.modal-body #branch_id').val(id);
                modal.find('.modal-body #enable_delivery_cost_ed').prop('checked', enableDeliveryCost == 1);
                modal.find('.modal-body #enable_rep_cut_ed').prop('checked', enableRepCut == 1);
                modal.find('.modal-body #retail_markup_ed').val(retailMarkup);
            });

            $('#deleteModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var id = button.data('id');
                var modal = $(this);
                $('#delete_branch').attr('action', '{{ route('branch.destroy', ':id') }}'.replace(
                    ':id', id));
            });
                   
            $('#branchForm').validate({
                rules: {
                    name: {
                        required: true,
                        uniqueName:true,
                    }

                },
                messages: {
                    name: {
                        required: "يرجى إدخال الاسم من فضلك.",
                        uniqueName:'هذا الاسم موجود بالفعل في النظام.'
                    },
                    
                },
                errorPlacement: function(error, element) {
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else if (element.hasClass('select2-hidden-accessible')) {
                        // ✅ التعامل مع `select2`
                        error.insertAfter(element.next('.select2'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                errorElement: "span",
                errorClass: "text-danger",
                highlight: function(element) {
                    $(element).closest('.form-group').addClass('has-error');
                },
                unhighlight: function(element) {
                    $(element).closest('.form-group').removeClass('has-error');
                }
            });

            $('#edit_branch').validate({
                rules: {
                    name: {
                        required: true,
                        uniqueName:true,
                    }

                },
                messages: {
                    name: {
                        required: "يرجى إدخال الاسم من فضلك.",
                        uniqueName:'هذا الاسم موجود بالفعل في النظام.'
                    },
                    
                },
                errorPlacement: function(error, element) {
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else if (element.hasClass('select2-hidden-accessible')) {
                        // ✅ التعامل مع `select2`
                        error.insertAfter(element.next('.select2'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                errorElement: "span",
                errorClass: "text-danger",
                highlight: function(element) {
                    $(element).closest('.form-group').addClass('has-error');
                },
                unhighlight: function(element) {
                    $(element).closest('.form-group').removeClass('has-error');
                }
            });

            $.validator.addMethod("uniqueName", function(value, element) {
                if (value == '') {
                    return isValid = true;
                }
                let isValid = false;
                $.ajax({
                    url: '{{ route('branch.checkName') }}', // مسار التحقق من الباركود
                    data: {
                        name: value,
                        id: $('#branch_id').val()
                    },
                    type: 'GET',
                    async: false, // تأكد من أن التحقق يتم بشكل متزامن
                    success: function(response) {
                        isValid = response.isUnique; // إذا كانت النتيجة صحيحة (فريد)
                    }
                });
                return isValid;
            }, "هذا الاسم موجود بالفعل في النظام.");
        });
    </script>
@endsection
