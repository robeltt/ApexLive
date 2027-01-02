FROM python:3.12-slim

ENV PYTHONUNBUFFERED=1

WORKDIR /app

COPY requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt

COPY store.py subscriber.py ./

USER nobody

CMD ["python", "subscriber.py"]
