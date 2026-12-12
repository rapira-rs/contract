<?php

declare(strict_types=1);

namespace Rapira\Grpc;

use Rapira\Dispatcher;

/**
 * The gRPC plugin's dispatcher. Obtain it from {@see \Rapira\get_dispatcher()} when the worker serves
 * the `grpc` section of `rapira.toml`.
 *
 * Whatever protocol a call arrived over, every request message crosses the boundary as the canonical
 * binary-protobuf encoding of the method's input message and the response crosses back the same way;
 * framing, compression, deadline parsing and per-protocol error encoding never reach the worker.
 *
 * ```php
 * $grpc = \Rapira\get_dispatcher();
 * assert($grpc instanceof \Rapira\Grpc\GrpcDispatcher);
 *
 * $router = new ServiceRouter();
 * foreach ($grpc->getServices() as $service) {
 *     $router->register($service, $container->get($service->name));
 * }
 *
 * try {
 *     while (true) {
 *         $call = $grpc->receive();
 *         try {
 *             $router->dispatch($call);
 *         } catch (\Rapira\Grpc\Exception\GrpcException $e) {
 *             $call->fail($e->status);
 *         }
 *     }
 * } catch (\Rapira\Exception\ClosedException) {
 *     // drained
 * }
 * ```
 */
interface GrpcDispatcher extends Dispatcher
{
    /**
     * Take a call if one is available right now. Never blocks.
     *
     * @return UnaryCall|ServerStreamingCall|ClientStreamingCall|BidiStreamingCall|null Null means
     *         no call is ready or the worker holds 128 unfinished calls.
     * @throws \Rapira\Exception\ClosedException No more calls will arrive for this app instance.
     */
    #[\Override]
    public function tryReceive(): UnaryCall|ServerStreamingCall|ClientStreamingCall|BidiStreamingCall|null;

    /**
     * Wait for the next call. The worker limit and wait rules of {@see Dispatcher::receive()} apply.
     *
     * @param int<-1, max> $timeout Time in microseconds. Use -1 to wait indefinitely or 0 to return immediately.
     * @throws \Rapira\Exception\TimeoutException No call became available in time, or $timeout is zero at the limit.
     * @throws \Error The worker holds 128 unfinished calls and $timeout is not zero.
     * @throws \Rapira\Exception\ClosedException No more calls will arrive for this app instance.
     */
    #[\Override]
    public function receive(int $timeout = -1): UnaryCall|ServerStreamingCall|ClientStreamingCall|BidiStreamingCall;

    /**
     * Live plugin counters. Observability only — never a control-flow source.
     */
    #[\Override]
    public function getInfo(): GrpcDispatcherInfo;

    /**
     * The services this plugin dispatches: the `services` entries of the `grpc` TOML section,
     * resolved against the host's descriptor registry at boot.
     *
     * @return list<ServiceInfo>
     */
    public function getServices(): array;
}
