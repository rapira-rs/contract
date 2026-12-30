# Changelog

## [0.12.1](https://github.com/rapira-rs/contract/compare/0.12.0...0.12.1) (2026-12-30)


### Features

* **tls:** widen Tls::$cipher to nullable string ([7b99dcd](https://github.com/rapira-rs/contract/commit/7b99dcd0bb729503e79286a4598772b5debc5571))

## [0.12.0](https://github.com/rapira-rs/contract/compare/0.11.0...0.12.0) (2026-12-21)


### Features

* add Future for client plugins' backend operations ([#35](https://github.com/rapira-rs/contract/issues/35)) ([fcceb47](https://github.com/rapira-rs/contract/commit/fcceb47fb3daf34cb38b079fb4598ee19df8d83b))
* **kv:** bound a storage's operations per caller with withTimeout() ([#38](https://github.com/rapira-rs/contract/issues/38)) ([fa2bc92](https://github.com/rapira-rs/contract/commit/fa2bc922c4ca2dec48c9b5afb26fa0a3e2abaf57))
* **kv:** declare named key-value storages behind one interface ([cd9ba3a](https://github.com/rapira-rs/contract/commit/cd9ba3a5d0f5cd718e261186361768040d5730e6))
* **kv:** declare the key-value plugin and reach client plugins by interface ([#19](https://github.com/rapira-rs/contract/issues/19)) ([cd9ba3a](https://github.com/rapira-rs/contract/commit/cd9ba3a5d0f5cd718e261186361768040d5730e6))
* **kv:** replace getTtl() with setTtl() ([cd9ba3a](https://github.com/rapira-rs/contract/commit/cd9ba3a5d0f5cd718e261186361768040d5730e6))


### Documentation

* **kv:** leave a failed write's outcome unknown ([fa2bc92](https://github.com/rapira-rs/contract/commit/fa2bc922c4ca2dec48c9b5afb26fa0a3e2abaf57))
* name interface accessors getX() ([94d416e](https://github.com/rapira-rs/contract/commit/94d416e64ccdba56c4c890a68e78fbd5d72f1fc0))
* specify the dispatcher limit and receive results at capacity ([#37](https://github.com/rapira-rs/contract/issues/37)) ([3bc1ad6](https://github.com/rapira-rs/contract/commit/3bc1ad62fb9c280432b895b1a9d8bc90297fd146))


### Miscellaneous

* release 0.12.0 ([ac57034](https://github.com/rapira-rs/contract/commit/ac570344e91e8cf0bcb07df7f5cf3b2f3ee95997))

## [0.11.0](https://github.com/rapira-rs/contract/compare/0.10.0...0.11.0) (2026-12-07)


### Features

* export OpenTelemetry spans through the host ([#31](https://github.com/rapira-rs/contract/issues/31)) ([f29c981](https://github.com/rapira-rs/contract/commit/f29c9819d5bbb062e6da032809c31ded20fa6451))


### Documentation

* **otel:** fix parentbased_always_off sampling behavior ([#32](https://github.com/rapira-rs/contract/issues/32)) ([6148a3d](https://github.com/rapira-rs/contract/commit/6148a3d38e7fd4c1ae1a0ebacca2e5aaacbfdc90))


### Miscellaneous

* release 0.11.0 ([86e69da](https://github.com/rapira-rs/contract/commit/86e69da082dcd1a1663565f601fdea2eab5e5754))

## [0.10.0](https://github.com/rapira-rs/contract/compare/0.9.2...0.10.0) (2026-12-04)


### Features

* count and list live objects to find leaks ([#15](https://github.com/rapira-rs/contract/issues/15)) ([23faddc](https://github.com/rapira-rs/contract/commit/23faddc3f29edee7a7e6ec1e72c8c2c51967a6d8))


### Bug Fixes

* **grpc:** import MessageStream in StreamingRequest ([#16](https://github.com/rapira-rs/contract/issues/16)) ([8dbd4e3](https://github.com/rapira-rs/contract/commit/8dbd4e37f24bc86faa523aad727535385722205a))


### Documentation

* add badges and an install section to the README ([#26](https://github.com/rapira-rs/contract/issues/26)) ([c396942](https://github.com/rapira-rs/contract/commit/c3969420ba26feaba1cdc688a644f57cedad7d71))
* add Psalm level and type coverage badges ([#30](https://github.com/rapira-rs/contract/issues/30)) ([31e0718](https://github.com/rapira-rs/contract/commit/31e0718c2b0b720848b7d7edb90c10729fa72c1e))
* add the Rapira logo to the README header ([a02ce1f](https://github.com/rapira-rs/contract/commit/a02ce1fe0796034645cae8210f0ce20ed213a830))
* **grpc:** keep the REST protocol case as an extension point ([#13](https://github.com/rapira-rs/contract/issues/13)) ([7cad44a](https://github.com/rapira-rs/contract/commit/7cad44a3cc806342c87b5ef433f53d24e73efb55))
* **grpc:** the first yield fixes the trailers of a successful stream ([#17](https://github.com/rapira-rs/contract/issues/17)) ([0a05851](https://github.com/rapira-rs/contract/commit/0a058519591f3c45bf9a7a47598d4492d477d23f))
* log() writes the record in the calling thread ([fd8ff17](https://github.com/rapira-rs/contract/commit/fd8ff17584ee9057d61d44e4f1f1a002411d59ae))
* point the Sponsor badge at rapira.rs/sponsor ([#27](https://github.com/rapira-rs/contract/issues/27)) ([d89dc60](https://github.com/rapira-rs/contract/commit/d89dc6048e589da89b3435524a19203fe9bba676))


### Code Refactoring

* analyse the stubs with Psalm ([#29](https://github.com/rapira-rs/contract/issues/29)) ([a562f8e](https://github.com/rapira-rs/contract/commit/a562f8e1030b5e7013a7c17ab73d44549c1b5341))


### Miscellaneous

* release 0.10.0 ([f9fb812](https://github.com/rapira-rs/contract/commit/f9fb812d0ee63bc64c63346cbe0001dca3b9e8aa))
