<ol>
    <li>
        <p>
            <a
                href="{{ env('MYFATOORAH_BASE_URL') }}"
                target="_blank"
            >
                {{ trans('plugins/payment::payment.service_registration', ['name' => 'MyFatoorah']) }}
            </a>
        </p>
    </li>
    <li>
        <p>
            {{ trans('plugins/payment::payment.goglam_myfatoorah_after_service_registration_msg', ['name' => 'MyFatoorah']) }}
        </p>
    </li>
    <li>
        <p>
            {{ trans('plugins/payment::payment.goglam_myfatoorah_enter_client_id_and_secret') }}
        </p>
    </li>
</ol>
