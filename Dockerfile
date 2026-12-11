FROM python:3.12-slim
WORKDIR /app
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt && useradd --create-home --uid 10001 badr && mkdir /data && chown badr:badr /data
COPY . .
USER badr
ENV DB_PATH=/data/badr.db COOKIE_SECURE=1
EXPOSE 8000
CMD ["gunicorn","--bind","0.0.0.0:8000","--workers","1","--threads","4","production:app"]
