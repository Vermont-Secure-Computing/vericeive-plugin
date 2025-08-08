// dogpay-block.js — no imports; use WP/WC globals safely
(function () {
  // Resolve globals safely
  var wpEl = window.wp && window.wp.element ? window.wp.element : null;
  var el = wpEl && typeof wpEl.createElement === 'function' ? wpEl.createElement : function(){};

  var registry =
    window.wc &&
    window.wc.wcBlocksRegistry &&
    typeof window.wc.wcBlocksRegistry.registerPaymentMethod === 'function'
      ? window.wc.wcBlocksRegistry
      : null;

  if (!registry) {
    console.warn('[DogPay] wcBlocksRegistry not ready');
    return;
  }

  // Safe logo (won’t crash if localized data isn’t there yet)
  var logoUrl = (window.DogPayBlockData && window.DogPayBlockData.logoUrl) ? DogPayBlockData.logoUrl : null;

  // Label component with debug
  var Label = function () {
    console.log('[DogPay] rendering label component', { hasLogo: !!logoUrl });
    return el(
      'div',
      { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
      [
        logoUrl ? el('img', { src: logoUrl, alt: 'DogPay Logo', width: 24, height: 24, key: 'logo' }) : null,
        el('span', { key: 'text' }, 'DogPay (Crypto)'),
      ]
    );
  };

  registry.registerPaymentMethod({
    name: 'dogpay',
    paymentMethodId: 'dogpay',
    label: el(Label, null),
    content: el('p', null, 'Pay securely with crypto via DogPay.'),
    edit: el('p', null, 'DogPay payment selected.'),
    canMakePayment: function () { return true; },
    ariaLabel: 'DogPay payment method',
    supports: { features: ['products'] },
  });

  if (typeof registry.getAllPaymentMethods === 'function') {
    console.log('[DogPay] methods:', registry.getAllPaymentMethods());
  }
  console.log('[DogPay Block] registered');
})();
