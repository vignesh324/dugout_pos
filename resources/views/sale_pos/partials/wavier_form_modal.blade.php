<style type="text/css">
    .signature-container {
        background-color: #fff;
        border: 2px solid #ced4da;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    canvas {
        display: block;
        border: 1px solid #ced4da;
    }
</style>

<!-- Edit discount Modal -->
<div class="modal-dialog modal-xl" role="document" style="max-width: 98vw;">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title">
                DUGOUT WAIVER FORM
            </h4>
        </div>
        <div class="modal-body">
            {!! Form::open(['route' => $submit_route, 'method' => $submit_method, 'id' => 'wavier-submit-form']) !!}
            <input type="hidden" name="customer_id" value="{{ Auth::user()->id }}">

            <table class="table table-bordered mb-4">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Is Waiver Form</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $pro)
                    <tr>
                        <td>
                            {{ $pro->name ?? '' }}
                            <input type="hidden" name="product_id[]" value="{{ $pro->id }}">
                        </td>
                        <td>{{ $pro->is_wavier_form == 1 ? 'Yes' : 'No' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <p><strong>PERSONAL, PARENTAL/GUARDIAN INDEMNITY AND WAIVER</strong><br>
                DUGOUT SPORTS AND ENTERTAINMENT RELEASE AND PARENT/GUARDIAN WAIVER OF LIABILITY</p>

            <div class="mb-4">
                <p><strong>PLEASE READ THIS DOCUMENT CAREFULLY.</strong> BY SIGNING IT, YOU AGREE TO BE BOUND BY THE
                    TERMS AND CONDITIONS. YOU ARE GIVING UP LEGAL RIGHTS.</p>
                <p><strong>THIS IS A LEGAL DOCUMENT. DO NOT SIGN IT UNLESS YOU UNDERSTAND IT.</strong></p>

                <p><strong>In consideration of being allowed to participate in any way in the Dugout Sports and
                        Entertainment programs, related events and activities, I, the undersigned, acknowledge,
                        appreciate and agree that:</strong></p>
                <ol>
                    <li>The risk of injury from the activities involved in this program is significant, including
                        the potential for permanent paralysis and death.</li>
                    <li>I knowingly and freely assume all such risks, both known and unknown, even if arising from
                        the negligence of the releases or others, and assume full responsibility for my
                        participation.</li>
                    <li>I willingly agree to comply with the stated and customary terms and conditions for
                        participation. If I observe any unusual significant hazard during my presence or
                        participation, I will remove myself from participation and bring such to the attention of
                        the nearest official immediately.</li>
                    <li>I, for myself and on behalf of my heirs, assigns, personal representatives and next of kin,
                        hereby release and hold harmless Dugout Sports and Entertainment, their officers,
                        officials, agents and/or employees, other participants, sponsoring agencies, sponsors,
                        advertisers and if applicable, owners and lessors of premises used to conduct the event
                        (releases), with respect to any and all injury, disability, death or loss or damage to
                        person or property incident to my involvement or participation in these programs,
                        whether arising from the negligence of releases or otherwise.</li>
                </ol>
            </div>

            <!-- Signature Pad Section -->
            <div class="mb-4">
                {!! Form::label('digital_signature', 'Digital Signature', ['class' => 'form-label font-weight-bold']) !!}
                <div class="signature-container border rounded p-2 bg-light">
                    <canvas id="signature-canvas" style="width: 100%; height: 200px;"></canvas>
                    <input type="hidden" id="digital_signature" name="digital_signature">
                </div>
                <div class="text-center mt-2">
                    <button type="button" class="btn btn-secondary btn-sm" id="clear-signature">Clear</button>
                </div>
            </div>

        </div>

        <div class="modal-footer">
            {!! Form::submit(__('messages.save'), [
            'class' => 'tw-dw-btn tw-dw-btn-primary tw-text-white',
            'id' => 'posWavierFormSaveBtn',
            ]) !!}
            <button type="button" class="tw-dw-btn tw-dw-btn-neutral tw-text-white"
                data-dismiss="modal">@lang('messages.cancel')</button>
        </div>
        {!! Form::close() !!}
    </div><!-- /.modal-content -->
</div><!-- /.modal-dialog -->


<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.6/dist/signature_pad.umd.min.js"></script>
<script>
    (function() {
        let signaturePad;
        let signaturePadInitialized = false;

        function resizeCanvas(canvas) {
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width = canvas.offsetWidth * ratio;
            canvas.height = 200 * ratio;
            canvas.getContext("2d").scale(ratio, ratio);
        }

        function updateSignatureInput() {
            const digitalSignatureInput = document.getElementById('digital_signature');
            if (!signaturePad || !digitalSignatureInput) return;

            if (signaturePad.isEmpty()) {
                digitalSignatureInput.value = '';
            } else {
                digitalSignatureInput.value = signaturePad.toDataURL();
            }
        }

        function initSignaturePad() {
            const canvas = document.getElementById('signature-canvas');
            const digitalSignatureInput = document.getElementById('digital_signature');

            if (!canvas || signaturePadInitialized) return;

            resizeCanvas(canvas);

            signaturePad = new SignaturePad(canvas);
            signaturePadInitialized = true;

            canvas.addEventListener('mouseup', updateSignatureInput);
            canvas.addEventListener('touchend', updateSignatureInput);

            document.getElementById('clear-signature')?.addEventListener('click', function() {
                signaturePad.clear();
                digitalSignatureInput.value = '';
            });
        }

        $(document).on('shown.bs.modal', '#wavierFormModal', function() {
            signaturePadInitialized = false;
            setTimeout(() => {
                initSignaturePad();
            }, 100);
        });

        $(document).on('hidden.bs.modal', '#wavierFormModal', function() {
            signaturePad?.clear();
            $('#digital_signature').val('');
            $('#wavierFormModal').html('');
            signaturePadInitialized = false;
        });

        document.getElementById('posWavierFormSaveBtn')?.addEventListener('click', function() {
            updateSignatureInput();
        });
    })();
</script>