/**
 * @file
 * Webpack configuration for the Glossary Tooltip front-end assets.
 *
 * - assets/js/*.js   -> dist/js/*.js
 * - assets/scss/*.scss -> dist/css/*.css
 *
 * `npm run build` makes minified production files (commit them, Drupal loads
 * them directly). `npm run dev` / `npm run watch` add source maps.
 */
const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const CssMinimizerPlugin = require('css-minimizer-webpack-plugin');
const RemoveEmptyScriptsPlugin = require('webpack-remove-empty-scripts');

module.exports = (env, argv) => {
  const isProduction = argv.mode === 'production';

  return {
    entry: {
      'js/glossary-tooltip': './assets/js/glossary-tooltip.js',
      'css/glossary-tooltip': './assets/scss/glossary-tooltip.scss',
    },

    output: {
      path: path.resolve(__dirname, 'dist'),
      filename: '[name].js',
      clean: true,
    },

    devtool: isProduction ? false : 'source-map',

    module: {
      rules: [
        {
          test: /\.scss$/,
          use: [
            MiniCssExtractPlugin.loader,
            {
              loader: 'css-loader',
              options: {
                // Keep url() paths as they are in the source.
                url: false,
                sourceMap: !isProduction,
              },
            },
            {
              loader: 'sass-loader',
              options: {
                sourceMap: !isProduction,
              },
            },
          ],
        },
      ],
    },

    plugins: [
      // Webpack creates an empty .js file for every SCSS entry; remove it.
      new RemoveEmptyScriptsPlugin(),
      new MiniCssExtractPlugin({
        filename: '[name].css',
      }),
    ],

    optimization: {
      minimize: isProduction,
      // '...' keeps the default JS minifier (Terser).
      minimizer: ['...', new CssMinimizerPlugin()],
    },

    performance: {
      hints: false,
    },
  };
};
