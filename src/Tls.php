<?php

declare(strict_types=1);

namespace Rapira;

/**
 * What the TLS handshake settled, for the connection this request arrived on. Both plugins put it on
 * their request shapes — {@see Http\Request::$tls}, {@see Grpc\Call\Context::$tls} — present only when
 * the listener terminated TLS itself: a plaintext listener behind a terminating proxy has none of
 * this, and the forwarding headers it sends instead are the framework's business.
 *
 * The certificate fields describe the *client's* certificate and are all null unless one was presented,
 * which happens only where the listener asks for it. They are the identity mTLS authenticates on.
 */
final readonly class Tls
{
    /**
     * @param non-empty-string $version Protocol version as the TLS stack names it: `TLSv1.3`, `TLSv1.2`.
     * @param non-empty-string|null $cipher Negotiated cipher suite name, such as `TLS_AES_256_GCM_SHA384`, or null when the transport does not expose it (for example QUIC and HTTP/3).
     * @param non-empty-string|null $negotiatedProtocol ALPN protocol such as `h3`, `h2`, or `http/1.1`, or null when the client offered no list. Not a substitute for {@see Http\Request::$protocol}, which says what was actually spoken.
     * @param non-empty-string|null $requestedServerName Name the client asked for through SNI, or null if
     *        it sent none. Not the `Host` header and not {@see Http\Request::$server}: this one chose the
     *        certificate, before any request existed, so it can disagree with both.
     * @param non-empty-string|null $certSerial Serial number of the client certificate, hex.
     * @param non-empty-string|null $certOrganization Organization named in the client certificate's
     *        subject.
     * @param non-empty-string|null $certFingerprint SHA-256 over the client certificate's DER form,
     *        lowercase hex — the value to pin against, since a serial is only unique per issuer.
     */
    public function __construct(
        public string $version,
        public ?string $cipher,
        public ?string $negotiatedProtocol,
        public ?string $requestedServerName,
        public ?string $certSerial,
        public ?string $certOrganization,
        public ?string $certFingerprint,
    ) {}
}
