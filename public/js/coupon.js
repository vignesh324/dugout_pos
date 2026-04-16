coupons_table = $('#coupons_table').DataTable({
    processing: true,
    serverSide: true,
    fixedHeader: false,
    ajax: base_path + '/coupon',
    columnDefs: [
        {
            targets: [0, 7],
            orderable: false,
            searchable: false,
        },
    ],
    aaSorting: [1, 'asc'],
    columns: [
        { data: 'row_select' },
        { data: 'name', name: 'coupon.name' },
        { data: 'code', name: 'coupon.code' },
        { data: 'starts_at', name: 'starts_at' },
        { data: 'ends_at', name: 'ends_at' },
        { data: 'coupon_type', name: 'coupon_type' },
        { data: 'coupon_amount', name: 'coupon_amount' },
        { data: 'is_active', name: 'is_active' },
        { data: 'action', name: 'action' },
    ],
});

$('.check_all').each(function () {
    var length = 0;
    var checked_length = 0;
    $(this)
        .closest('.check_group')
        .find('.input-icheck')
        .each(function () {
            length += 1;
            if ($(this).iCheck('update')[0].checked) {
                checked_length += 1;
            }
        });
    length = length - 1;
    if (checked_length != 0 && length == checked_length) {
        $(this).iCheck('check');
    }
});

$('.coupon_modal').on('shown.bs.modal', function () {
    $('.coupon_modal')
        .find('.select2')
        .each(function () {
            var $p = $(this).parent();
            $(this).select2({ dropdownParent: $p });
        });
    //initialize iCheck
    $('input[type="checkbox"].input-icheck, input[type="radio"].input-icheck').iCheck({
        checkboxClass: 'icheckbox_square-blue',
        radioClass: 'iradio_square-blue',
    });
    $(document).on('ifChecked', '.check_all', function () {
        $(this)
            .closest('.check_group')
            .find('.input-icheck')
            .each(function () {
                $(this).iCheck('check');
            });
    });
    $(document).on('ifUnchecked', '.check_all', function () {
        $(this)
            .closest('.check_group')
            .find('.input-icheck')
            .each(function () {
                $(this).iCheck('uncheck');
            });
    });

    //Datetime picker
    $('.coupon_modal .coupon_date').datetimepicker({
        format: moment_date_format + ' ' + moment_time_format,
        ignoreReadonly: true,
    });

    $('form#coupon_form').validate();
});

$(document).on('submit', 'form#coupon_form', function (e) {
    e.preventDefault();
    var form = $(this);
    var data = form.serialize();

    $.ajax({
        method: $(this).attr('method'),
        url: $(this).attr('action'),
        dataType: 'json',
        data: data,
        beforeSend: function (xhr) {
            __disable_submit_button(form.find('button[type="submit"]'));
        },
        success: function (result) {
            if (result.success == true) {
                $('div.coupon_modal').modal('hide');
                toastr.success(result.msg);
                coupons_table.ajax.reload();
            } else {
                toastr.error(result.msg);
            }
        },
        error: function (result) {
            if (result.status === 422 && result.responseJSON?.errors) {
                const errors = result.responseJSON.errors;
                // Clear old errors
                $('.error').remove();
                $.each(errors, function (field, messages) {
                    const input = $('#' + field);

                    if (input.length) {
                        input.after(
                            '<label class="error" for="' + field + '">' +
                            messages[0] +
                            '</label>'
                        );
                    }
                });
            }
        },
        complete: function () {
            form.find('button[type="submit"]').prop('disabled', false);
        },
    });
});

$(document).on('click', 'button.delete_coupon_button', function () {
    swal({
        title: LANG.sure,
        icon: 'warning',
        buttons: true,
        dangerMode: true,
    }).then(willDelete => {
        if (willDelete) {
            var href = $(this).data('href');
            var data = $(this).serialize();

            $.ajax({
                method: 'DELETE',
                url: href,
                dataType: 'json',
                data: data,
                success: function (result) {
                    if (result.success == true) {
                        toastr.success(result.msg);
                        coupons_table.ajax.reload();
                    } else {
                        toastr.error(result.msg);
                    }
                },
            });
        }
    });
});