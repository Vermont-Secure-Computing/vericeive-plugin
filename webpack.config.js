const path = require('path');

module.exports = {
  entry: './assets/js/dogpay-block.js',
  output: {
    path: path.resolve(__dirname, 'build'),
    filename: 'dogpay-block.build.js',
    libraryTarget: 'this',
  },
  module: {
    rules: [
      {
        test: /\.js$/,
        use: {
          loader: 'babel-loader',
          options: {
            presets: ['@babel/preset-env'],
          },
        },
        exclude: /node_modules/,
      },
    ],
  },
  externals: {
    '@wordpress/element': 'wp.element',
    '@woocommerce/blocks-registry': ['wc', 'wcBlocksRegistry'],
  },
  optimization: {
    sideEffects: true,
    usedExports: true,
  },
  devtool: 'source-map',
  mode: 'production',
};
