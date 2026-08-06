from dataclasses import dataclass, field

from tos.models.timeline_event import TimelineEvent


@dataclass(slots=True)
class Timeline:

    events: list[TimelineEvent] = field(default_factory=list)

    current_index: int = 0

    completed: bool = False

    def current(self) -> TimelineEvent | None:

        if self.current_index >= len(self.events):
            return None

        return self.events[self.current_index]


    def peek_next(self) -> TimelineEvent | None:

        index = self.current_index + 1

        if index >= len(self.events):
            return None

        return self.events[index]

    def advance(self) -> TimelineEvent | None:

        if self.current_index < len(self.events):
            self.current_index += 1

        if self.current_index >= len(self.events):
            self.completed = True
            return None

        return self.events[self.current_index]
