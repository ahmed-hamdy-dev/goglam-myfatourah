<?php

namespace Botble\GoglamMyfatoorah\Forms;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Forms\FieldOptions\CheckboxFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\OnOffCheckboxField;
use Botble\Payment\Forms\PaymentMethodForm;

use Botble\Base\Forms\FieldOptions\NameFieldOption;
use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\Fields\TextField;

use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;

use Botble\Base\Forms\FormAbstract;
use Botble\GoglamMyfatoorah\Http\Requests\GoglamMyfatoorahRequest;
use Botble\GoglamMyfatoorah\Models\GoglamMyfatoorah;

class GoglamMyfatoorahForm extends PaymentMethodForm
{
    // public function setup(): void
    // {
    //     $this
    //         ->model(GoglamMyfatoorah::class)
    //         ->setValidatorClass(GoglamMyfatoorahRequest::class)
    //         ->add('name', TextField::class, NameFieldOption::make()->required())
    //         ->add('status', SelectField::class, StatusFieldOption::make())
    //         ->setBreakFieldPoint('status');
    // }
    public function setup(): void
    {
        parent::setup();

        $this
            ->paymentId(GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME)
            ->paymentName('MyFatoorah')
            ->paymentDescription(trans('plugins/payment::payment.goglam_myfatoorah_description'))
            ->paymentLogo(url('vendor/goglam-myfatoorah/images/myfatoorah.png'))
            ->paymentUrl('https://myfatoorah.com')
            ->defaultDescriptionValue(__('You will be redirected to :name to complete the payment.', ['name' => 'MyFatoorah']))
            ->paymentInstructions(view('plugins/goglam-myfatoorah::instructions')->render())
            // ->add(
            //     sprintf('payment_%s_client_id', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME),
            //     TextField::class,
            //     TextFieldOption::make()
            //         ->label(trans('plugins/payment::payment.client_id'))
            //         ->value(BaseHelper::hasDemoModeEnabled() ? '*******************************' : get_payment_setting('client_id', 'goglam_myfatoorah'))
            // )
            // ->add(
            //     sprintf('payment_%s_client_secret', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME),
            //     'password',
            //     TextFieldOption::make()
            //         ->label(trans('plugins/payment::payment.client_secret'))
            //         ->value(BaseHelper::hasDemoModeEnabled() ? '*******************************' : get_payment_setting('client_secret', 'goglam_myfatoorah'))
            // )
            ->add(
                sprintf('payment_%s_api_key', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME),
                TextareaField::class,
                TextareaFieldOption::make()
                    ->label(trans('plugins/payment::payment.api_key'))
                    ->value(BaseHelper::hasDemoModeEnabled() ? '*******************************' : get_payment_setting('api_key', 'goglam_myfatoorah'))
            )
            ->add(
                sprintf('payment_%s_mode', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME),
                OnOffCheckboxField::class,
                CheckboxFieldOption::make()
                    ->label(trans('plugins/payment::payment.live_mode'))
                    ->value(get_payment_setting('mode', GOGLAM_MYFATOORAH_PAYMENT_METHOD_NAME, true))
            );
    }
}
