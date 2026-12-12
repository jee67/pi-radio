FROM python:3.12-alpine
RUN apk add --no-cache git docker-cli docker-cli-compose
WORKDIR /opt/updater
COPY server.py update_worker.py ./
EXPOSE 8090
CMD ["python", "server.py"]
RUN git config --global credential.helper 'store --file=/root/.git-credentials'
RUN git config --global --add safe.directory /opt/jee-pi-radio
