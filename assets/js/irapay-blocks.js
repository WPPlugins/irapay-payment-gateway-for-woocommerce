(function () {
	if (!window.wc || !window.wc.wcBlocksRegistry || !window.wp || !window.wp.element) {
		return;
	}
	var registerPaymentMethod = window.wc.wcBlocksRegistry.registerPaymentMethod;
	var getSetting = window.wc.wcSettings.getSetting;
	var createElement = window.wp.element.createElement;
	var decodeEntities = window.wp.htmlEntities.decodeEntities;

	var settings = getSetting('irapay_data', {});
	var title = decodeEntities(settings.title || 'QRIS & Virtual Account (Irapay)');
	var description = decodeEntities(
		settings.description || 'Pay instantly using QRIS or Indonesian Bank Virtual Account.'
	);

	var Content = function () {
		return createElement('p', null, description);
	};

	var Label = function () {
		return createElement('span', { style: { fontWeight: 600 } }, title);
	};

	registerPaymentMethod({
		name: 'irapay',
		label: createElement(Label, null),
		content: createElement(Content, null),
		edit: createElement(Content, null),
		canMakePayment: function () {
			return true;
		},
		ariaLabel: title,
		supports: {
			features: settings.supports || ['products'],
		},
	});
})();
