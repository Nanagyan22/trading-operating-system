from __future__ import annotations

from queue import Queue


class RuntimeQueue:

    def __init__(self):

        self._queue = Queue()

    def push(self, item):

        self._queue.put(item)

    def pop(self):

        return self._queue.get()

    def empty(self):

        return self._queue.empty()

    def size(self):

        return self._queue.qsize()
