const path = require('path');

module.exports = {
  entry: './assets/js/dogpay-block.js',
  output: {
    path: path.resolve(__dirname, 'build'),
    filename: 'dogpay-block.build.js',
  },
  module: {
    rules: [
      {
        test: /\.js$/,
        use: 'babel-loader',
        exclude: /node_modules/,
      },
    ],
  },
  optimization: {
    sideEffects: false,
    providedExports: false,
    usedExports: false,
  },
  externals: {
    '@wordpress/element': 'wp.element',
    '@woocommerce/blocks-registry': ['wc', 'wcBlocksRegistry'],
  },  
  mode: 'production',
};
