FROM nginx:1.27-alpine AS base
COPY infra/docker/nginx/nginx-fleetbase.conf /etc/nginx/conf.d/default.conf

FROM base AS dev
