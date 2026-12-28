FROM alpine:3.25

RUN apk add --no-cache chromium-headless-shell socat ttf-freefont \
    && adduser -D browser

USER browser

EXPOSE 9222

# Chromium listens on loopback only, socat exposes it to the compose network.
# Its sandbox needs privileges the container lacks, so the container is the sandbox.
CMD ["sh", "-c", "socat TCP-LISTEN:9222,fork,reuseaddr TCP:127.0.0.1:9223 & exec chromium-headless-shell --headless --no-sandbox --disable-gpu --disable-dev-shm-usage --remote-debugging-port=9223"]
