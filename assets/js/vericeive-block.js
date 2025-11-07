// vericeive-block.js — no imports; use WP/WC globals safely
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
    console.warn('[Vericeive] wcBlocksRegistry not ready');
    return;
  }

  // Safe logo (won’t crash if localized data isn’t there yet)
  var logoUrl = (window.VericeiveBlockData && window.VericeiveBlockData.logoUrl) ? VericeiveBlockData.logoUrl : null;

  // Label component with debug
  var Label = function () {
    console.log('[Vericeive] rendering label component', { hasLogo: !!logoUrl });
    return el(
      'div',
      { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
      [
        logoUrl ? el('img', { src: logoUrl, alt: 'Vericeive Logo', width: 24, height: 24, key: 'logo' }) : null,
        el('span', { key: 'text' }, 'Vericeive (Crypto)'),
      ]
    );
  };

  registry.registerPaymentMethod({
    name: 'vericeive',
    paymentMethodId: 'vericeive',
    label: el(Label, null),
    content: el('p', null, 'Pay securely with crypto via Vericeive.'),
    edit: el('p', null, 'Vericeive payment selected.'),
    canMakePayment: function () { return true; },
    ariaLabel: 'Vericeive payment method',
    supports: { features: ['products'] },
  });

  if (typeof registry.getAllPaymentMethods === 'function') {
    console.log('[Vericeive] methods:', registry.getAllPaymentMethods());
  }
  console.log('[Vericeive Block] registered');
})();
