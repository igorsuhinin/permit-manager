FROM mcr.microsoft.com/playwright:v1.66.1-noble@sha256:6e51ecafc37cbc4a35e851b5610767561f89e7f0de7d2e91032b74a24f854199

RUN apt-get update \
    && apt-get install -y --no-install-recommends poppler-utils \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /work
COPY tests/Browser/package.json tests/Browser/package-lock.json ./
RUN npm ci --ignore-scripts --no-fund
COPY tests/Browser/ ./
RUN node tooling/check.js

ENV HOME=/tmp/browser-home
CMD ["npm", "test"]
