<div class="modal-dialog modal-xl no-print" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close no-print" data-dismiss="modal" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">
            <div class="wavier-form">
                <h4>Wavier Form for Transaction #{{ $transaction->invoice_no }}</h4>

                <p><strong>Signature:</strong></p>
                <img src="{{ asset($signature_path) }}" alt="Digital Signature"
                    style="max-width: 300px; border: 1px solid #ccc;">

                <h5>Products</h5>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Product ID</th>
                            <th>Name</th>
                            <th>Variation ID</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>{{ $product['product_id'] }}</td>
                                <td>{{ $product['product_name'] }}</td>
                                <td>{{ $product['variation_id'] }}</td>
                                <td>{{ $product['quantity'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
