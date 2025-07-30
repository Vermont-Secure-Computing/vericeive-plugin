import { createElement } from '@wordpress/element';
import { registerPaymentMethod } from '@woocommerce/blocks-registry';

const DogPayContent = () =>
    createElement('div', { style: { display: 'flex', alignItems: 'center', gap: '8px' } }, [
        createElement('img', {
            src: DogPayBlockData.logoUrl,
            alt: 'DogPay Logo',
            width: 24,
            height: 24,
            key: 'logo',
        }),
        createElement('span', { key: 'text' }, 'DogPay (Crypto)'),
    ]);

registerPaymentMethod({
  name: 'dogpay',
  label: createElement(DogPayContent),
  content: createElement('p', null, 'Pay securely with crypto via DogPay.'),
  edit: createElement('p', null, 'DogPay payment selected.'),
  canMakePayment: () => true,
  ariaLabel: 'DogPay payment method',
  supports: {
    features: ['products'],
  },
});

console.log('[DogPay Block] registered');
