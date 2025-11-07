const path = require('path');

module.exports = {
  entry: {
    'vericeive-block': './assets/js/vericeive-block.js',
  },
  output: {
    path: path.resolve(__dirname, 'build'),
    filename: '[name].build.js', // will produce vericeive-block.build.js & vericeive-admin.build.js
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
