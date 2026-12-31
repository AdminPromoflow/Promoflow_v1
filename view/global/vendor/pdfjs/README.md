# PDF.js

Promoflow uses the browser build of Mozilla PDF.js from `pdfjs-dist` 5.6.205, under the Apache 2.0 license in LICENSE. The minified files from `legacy/build` use the extension `.js` here so existing PHP and Apache deployments serve them as JavaScript modules. Keep the worker, main module and WebAssembly decoders from the same release together.

Source package at [npm](https://www.npmjs.com/package/pdfjs-dist/v/5.6.205). Decoder licenses are in `wasm/`. The Pending Proof viewer loads the library locally when a job with a customer PDF is expanded.
