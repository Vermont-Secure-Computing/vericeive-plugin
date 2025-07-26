import { createElement } from '@wordpress/element';
import { registerPaymentMethod } from '@woocommerce/blocks-registry';

registerPaymentMethod({
  name: 'dogpay',
  label: 'DogPay (Crypto)',
  content: createElement('p', null, 'Pay securely with crypto via DogPay.'),
  edit: createElement('p', null, 'DogPay payment selected.'),
  canMakePayment: () => true,
  ariaLabel: 'DogPay payment method',
  supports: {
    features: ['products'],
  },
});

console.log('[DogPay Block] registered');
