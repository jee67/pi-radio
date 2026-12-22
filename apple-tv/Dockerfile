FROM python:3.12-slim-trixie
RUN apt-get update && apt-get install -y --no-install-recommends shairport-sync nqptp alsa-utils     && rm -rf /var/lib/apt/lists/*
WORKDIR /srv
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt
COPY server.py .
ENV PYTHONUNBUFFERED=1
CMD ["sh","-c","nqptp -v; exec uvicorn server:app --host 0.0.0.0 --port 8090"]
