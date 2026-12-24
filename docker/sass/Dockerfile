# Dart Sass officiel, version fixée (S1-01, #22).
# Il n'existe pas d'image Docker officielle de Dart Sass : on télécharge l'archive
# autonome publiée sur GitHub et on vérifie son empreinte SHA-256 avant de l'installer.
FROM alpine:3.22

ARG SASS_VERSION=2.3.0
ARG SASS_SHA256_X64=8d9a4a6bce7af468bd65f9c2198e6e410d531018883aa38d2ba44999d9054afe
ARG SASS_SHA256_ARM64=45be3f2e76cabcee6f0f51d25048a40f863344c744348b434c91a268f1ef513b
# Fourni par Docker : amd64 (PC) ou arm64 (Mac Apple Silicon).
ARG TARGETARCH

RUN set -eu; \
    case "${TARGETARCH:-amd64}" in \
      amd64) arch=x64;   sum="$SASS_SHA256_X64" ;; \
      arm64) arch=arm64; sum="$SASS_SHA256_ARM64" ;; \
      *) echo "Architecture non prise en charge : $TARGETARCH" >&2; exit 1 ;; \
    esac; \
    file="dart-sass-${SASS_VERSION}-linux-${arch}-musl.tar.gz"; \
    wget -q -O "/tmp/$file" "https://github.com/sass/dart-sass/releases/download/${SASS_VERSION}/$file"; \
    echo "$sum  /tmp/$file" | sha256sum -c -; \
    tar -xzf "/tmp/$file" -C /opt; \
    rm "/tmp/$file"; \
    ln -s /opt/dart-sass/sass /usr/local/bin/sass; \
    sass --version

COPY compile.sh /usr/local/bin/compile-styles
RUN chmod +x /usr/local/bin/compile-styles

ENTRYPOINT ["compile-styles"]
