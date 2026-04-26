<ul>
    @foreach ($payments->payments as $payment)
        <li>
            @include('plugins/goglam-myfatoorah::detail', compact('payment'))
        </li>
    @endforeach
</ul>
